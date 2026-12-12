<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'HOSTCON')</title>
    <style>
        :root { color-scheme: light; color: #142a30; background: #f4f6f2; font-family: system-ui, sans-serif; }
        * { box-sizing: border-box; }
        body { margin: 0; }
        a { color: #0f5b4d; text-underline-offset: .22em; }
        header, main, footer { width: min(100% - 2.5rem, 64rem); margin-inline: auto; }
        header { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding-block: 1.5rem; border-bottom: 1px solid #c9d7d0; }
        main { padding-block: clamp(2rem, 8vw, 5rem); }
        footer { border-top: 1px solid #c9d7d0; padding-block: 1.5rem; color: #3e5653; }
        h1 { max-width: 18ch; font-size: clamp(2rem, 6vw, 4.5rem); letter-spacing: -.045em; line-height: 1.04; margin: 0 0 1rem; }
        p { max-width: 60ch; line-height: 1.55; }
        .brand { color: #142a30; font-size: 1.3rem; font-weight: 800; letter-spacing: -.035em; text-decoration: none; }
        .plans { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 18rem), 1fr)); gap: 1rem; margin-block: 2rem; }
        .plan { padding: 1.35rem; background: #fff; border: 1px solid #c9d7d0; border-radius: .75rem; }
        .plan h2 { margin: 0; font-size: 1.15rem; }
        .price { font-size: 1.7rem; font-weight: 750; margin: .65rem 0; }
        .button { border: 0; background: #124c3f; color: #fff; display: inline-block; padding: .75rem 1rem; border-radius: .38rem; font: inherit; font-weight: 650; text-decoration: none; cursor: pointer; }
        .button:focus-visible, a:focus-visible { outline: 2px solid #15636d; outline-offset: 4px; }
    </style>
</head>
<body>
    <header><a class="brand" href="{{ route('home') }}">HOSTCON</a><span>En colaboración con EpicStudio</span></header>
    <main>@yield('content')</main>
    <footer>El correo empresarial se gestiona en Google Workspace.</footer>
</body>
</html>
