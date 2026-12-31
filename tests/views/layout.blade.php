<!DOCTYPE html>
<html lang="de">
<head>
    @include('moonshine-seo::head', ['fallbackTitle' => trim($__env->yieldContent('title'))])
</head>
<body>
    @yield('content')
</body>
</html>
