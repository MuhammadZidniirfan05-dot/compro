<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="geo.region" content="ID-JT">
    <meta name="geo.placename" content="Semarang">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    <x-inertia::head />

    @verbatim
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": ["ResearchOrganization", "ProfessionalService"],
        "name": "PT BATANI Innovation Research",
        "alternateName": "BATANI",
        "url": "https://batani.id",
        "logo": "https://batani.id/favicon.png",
        "description": "Perusahaan riset, kajian strategis, konsultasi kebijakan publik, pengembangan sistem informasi (IT), dan inovasi teknologi berbasis data di Semarang, Jawa Tengah.",
        "email": "researchbataniinnovation@gmail.com",
        "address": {
            "@type": "PostalAddress",
            "streetAddress": "Jl. Bukit Unggul Raya No.26, Bendan Ngisor, Kec. Gajahmungkur",
            "addressLocality": "Kota Semarang",
            "addressRegion": "Jawa Tengah",
            "postalCode": "50233",
            "addressCountry": "ID"
        },
        "areaServed": [
            { "@type": "City", "name": "Semarang" },
            { "@type": "AdministrativeArea", "name": "Jawa Tengah" },
            { "@type": "Country", "name": "Indonesia" }
        ],
        "openingHoursSpecification": [
            {
                "@type": "OpeningHoursSpecification",
                "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday"],
                "opens": "08:30",
                "closes": "16:30"
            }
        ],
        "sameAs": [
            "https://www.instagram.com/batani.research/"
        ]
    }
    </script>
    @endverbatim
</head>
<body class="bg-white text-ink antialiased selection:bg-brand-blue selection:text-white">
    <x-inertia::app />
</body>
</html>
