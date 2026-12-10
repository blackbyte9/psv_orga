<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pferdesportverein Ulm/Neu-Ulm e.V.</title>
    <meta name="description" content="Reitschule, Einstellerplätze und Neuigkeiten des Pferdesportvereins Ulm/Neu-Ulm e.V.">
    <style>
        :root { --blue: #1d3f9a; --blue-dark: #142c6e; --bg: #f5f7fb; --text: #1f2937; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: var(--text); background: var(--bg); line-height: 1.6; }
        a { color: var(--blue); }
        header { background: #fff; border-bottom: 1px solid #e5e7eb; }
        .bar { max-width: 1080px; margin: 0 auto; padding: .75rem 1.25rem; display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
        .bar img { height: 64px; width: auto; display: block; }
        nav { display: flex; gap: .75rem; align-items: center; flex-wrap: wrap; }
        nav a { text-decoration: none; font-weight: 600; padding: .5rem .9rem; border-radius: .4rem; }
        nav a.btn { background: var(--blue); color: #fff; }
        nav a.btn:hover { background: var(--blue-dark); }
        .hero { background: linear-gradient(135deg, var(--blue-dark), var(--blue)); color: #fff; }
        .hero div { max-width: 1080px; margin: 0 auto; padding: 4rem 1.25rem; }
        .hero h1 { margin: 0 0 1rem; font-size: clamp(1.75rem, 4vw, 2.75rem); line-height: 1.2; }
        .hero p { max-width: 46rem; font-size: 1.1rem; margin: 0; }
        main { max-width: 1080px; margin: 0 auto; padding: 2.5rem 1.25rem; }
        .grid { display: grid; gap: 1.25rem; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
        .card { background: #fff; border-radius: .75rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        .card h2 { margin-top: 0; color: var(--blue); font-size: 1.2rem; }
        .contact { margin-top: 2rem; }
        footer { text-align: center; color: #6b7280; font-size: .9rem; padding: 2rem 1rem; }
    </style>
</head>
<body>
    <header>
        <div class="bar">
            <a href="{{ route('home') }}"><img src="{{ asset('images/psv-logo.png') }}" alt="Pferdesportverein Ulm/Neu-Ulm e.V."></a>
            <nav>
                @auth
                    @can('access admin')
                        <a class="btn" href="{{ url('/admin') }}">Verwaltung</a>
                    @endcan
                    <form method="POST" action="{{ url('/admin/logout') }}" style="margin:0">
                        @csrf
                        <button type="submit" style="background:none;border:0;font:inherit;font-weight:600;color:var(--blue);cursor:pointer;padding:.5rem .9rem">Abmelden</button>
                    </form>
                @else
                    <a class="btn" href="{{ url('/admin/login') }}">Anmelden</a>
                @endauth
            </nav>
        </div>
    </header>

    <section class="hero">
        <div>
            <h1>Herzlich willkommen beim PSV Ulm | Neu-Ulm e.V.!</h1>
            <p>Du interessierst Dich für den Pferdesport, möchtest Reitstunden nehmen oder suchst einen passenden Stall, um Dein Pferd einzustellen? Hier findest Du alle Infos zur Reitschule, für Einsteller sowie Neuigkeiten zum Verein.</p>
        </div>
    </section>

    <main>
        <div class="grid">
            <div class="card">
                <h2>Unsere Anlage</h2>
                <p>Neben zwei Hallen, einem Reitplatz und Paddocks bietet die Anlage viel Platz und große Boxen für die vierbeinigen Bewohner. Aktuell beherbergen wir 5 Schulpferde und 5 eingestellte Privatpferde.</p>
            </div>
            <div class="card">
                <h2>Reitschule</h2>
                <p>Kindern, Jugendlichen und Erwachsenen vermitteln wir theoretische Kenntnisse rund ums Pferd ebenso wie praktisches reiterliches Können. Neugierig geworden? Einfach einen unverbindlichen Termin vereinbaren und vorbeikommen!</p>
            </div>
            <div class="card">
                <h2>Einsteller</h2>
                <p>Uns sind Tierwohl und die Gemeinschaft unter den Mitgliedern besonders wichtig. Wir bemühen uns, Wünschen unserer Einsteller – z. B. bei Futter und Pflege – nachzukommen. Gastboxen für temporäre Einsteller sind auf Anfrage möglich.</p>
            </div>
        </div>

        <div class="card contact">
            <h2>Kontakt</h2>
            <p>
                E-Mail: <a href="mailto:info@psvulm-neuulm.de">info@psvulm-neuulm.de</a><br>
                WhatsApp: <a href="tel:+491756533058">0175 6533058</a> – wir rufen auch gerne zurück.
            </p>
        </div>
    </main>

    <footer>&copy; {{ date('Y') }} Pferdesportverein Ulm/Neu-Ulm e.V.</footer>
</body>
</html>
