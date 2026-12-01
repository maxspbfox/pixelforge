#!/usr/bin/env bash
# Deploys one release (a commit SHA). Called by GitHub Actions over SSH with a key
# that can run only this script:
#   restrict,command="/opt/pixelforge/deploy.sh" ssh-ed25519 AAAA... github-actions-pixelforge
# The SHA is the "command" of the SSH session, the registry token comes on stdin.
# By hand, an image that is already on the server (a rollback): ./deploy.sh <sha>
set -euo pipefail
cd "$(dirname "$(readlink -f "$0")")"

APP_IMAGE=ghcr.io/maxspbfox/pixelforge-app
WEB_IMAGE=ghcr.io/maxspbfox/pixelforge-web

release="${SSH_ORIGINAL_COMMAND:-${1:-}}"
if [[ ! "$release" =~ ^[0-9a-f]{40}$ ]]; then
    echo "Usage: deploy.sh <full commit sha>" >&2
    exit 2
fi

exec 9> .deploy.lock
flock -n 9 || { echo "Another deploy is running" >&2; exit 1; }

# --- Images ------------------------------------------------------------------
if [[ -n "${SSH_ORIGINAL_COMMAND:-}" ]]; then
    # The token lives as long as the workflow and is not kept on the server.
    DOCKER_CONFIG="$(mktemp -d)"
    export DOCKER_CONFIG
    trap 'rm -rf "$DOCKER_CONFIG"' EXIT
    docker login ghcr.io -u github-actions --password-stdin > /dev/null
    docker pull -q "$APP_IMAGE:$release"
    docker pull -q "$WEB_IMAGE:$release"
else
    docker image inspect "$APP_IMAGE:$release" "$WEB_IMAGE:$release" > /dev/null
fi

previous="$(sed -n 's/^RELEASE=//p' release.env 2>/dev/null || true)"

use_release() {
    echo "RELEASE=$1" > release.env
    docker run --rm --entrypoint cat "$APP_IMAGE:$1" deploy/compose.yml > compose.yml.part
    mv compose.yml.part compose.yml
}

# No ports are published, so nginx is asked from inside its container.
is_healthy() {
    for _ in $(seq 1 18); do
        if ./dc exec -T web wget -q -T 5 -O /dev/null http://127.0.0.1/up < /dev/null 2>/dev/null; then
            return 0
        fi
        sleep 5
    done

    return 1
}

restore() {
    ./dc logs --tail 40 app web >&2 || true

    if [[ -n "$previous" && "$previous" != "$release" ]]; then
        echo "Failed: back to $previous (migrations are not rolled back)" >&2
        use_release "$previous"
        ./dc up -d --remove-orphans
    fi

    exit 1
}

# --- Release -----------------------------------------------------------------
use_release "$release"

./dc up -d --wait db || restore

if [[ -n "$previous" ]]; then
    ./backup.sh || restore
fi

./dc run --rm -T app php artisan migrate --force < /dev/null || restore
./dc up -d --remove-orphans || restore
is_healthy || restore

echo "Deployed: $release"

# --- Old images: the last ones stay for a rollback ---------------------------
for image in "$APP_IMAGE" "$WEB_IMAGE"; do
    { docker images "$image" --format '{{.Tag}}' | grep -vxF -e "$release" -e "${previous:-none}" || true; } \
        | tail -n +2 | xargs -r -I{} docker rmi "$image:{}" > /dev/null || true
done
