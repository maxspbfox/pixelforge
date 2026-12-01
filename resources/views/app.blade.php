<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @vite('resources/js/app.js')
    <x-inertia::head />
    @routes
</head>
<body>
<x-inertia::app />
</body>
</html>
