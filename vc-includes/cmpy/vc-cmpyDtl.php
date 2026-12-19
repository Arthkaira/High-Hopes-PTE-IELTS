<?php

if (!function_exists('vc_cmpy_details')) {
    function vc_cmpy_details(): array
    {
        static $details = null;

        if ($details !== null) {
            return $details;
        }

        $details = [
            'company' => [
                'name' => 'High Hopes PTE & IELTS',
                'legal_name' => 'High Hopes PTE & IELTS',
                'tagline' => 'PTE, IELTS & NAATI CCL Coaching',
                'short_description' => "High Hopes PTE & IELTS provides professional PTE Academic, IELTS, and NAATI CCL exam preparation and coaching in Canning Vale, WA, Australia.",
                'footer_description' => 'High Hopes PTE & IELTS provides top-quality coaching and guidance for PTE Academic, IELTS, and NAATI CCL exam preparation in Western Australia.',
                'founded_year' => '2026',
                'copyright_year' => '2026',
                'abn' => '00 000 000 000',
                'service_area' => 'Australia',
                'service_type' => 'PTE & IELTS Coaching',
            ],
            'brand' => [
                'website' => 'https://highhopesptenielts.com.au/',
                'home_path' => '/',
                'site_name' => 'High Hopes PTE & IELTS',
                'logo_url' => '/assets/imgs/logo/logo.webp',
                'logo_alt' => 'High Hopes PTE & IELTS Logo',
                'og_default_image' => '/assets/imgs/breadcrumb/breadcrumb.png',
                'theme_color' => '#E5232B',
            ],
            'contact' => [
                'numbers' => [
                    [
                        'label' => '0431 549 455',
                        'uri' => 'tel:0431549455',
                        'type' => 'primary',
                    ],
                ],
                'emails' => [
                    [
                        'label' => 'info@highhopesptenielts.com.au',
                        'uri' => 'mailto:info@highhopesptenielts.com.au',
                        'type' => 'primary',
                    ],
                ],
                'address_summary' => 'Suite 18/2 Batman Rd, Canning Vale WA 6155',
                'country' => 'Australia',
            ],
            'branches' => [
                'canning_vale' => [
                    'name' => 'Canning Vale Branch',
                    'label' => 'Canning Vale WA Australia',
                    'street_address' => 'Suite 18/2 Batman Rd',
                    'locality' => 'Canning Vale',
                    'region' => 'WA',
                    'postal_code' => '6155',
                    'country' => 'Australia',
                    'country_code' => 'AU',
                ],
            ],
            'social' => [
                'facebook' => '#',
                'instagram' => '#',
                'twitter' => '#',
                'linkedin' => '#',
                'google' => '#',
                'youtube' => '#',
                'snapchat' => '#',
                'threads' => '#',
                'pinterest' => '#',
                'whatsapp' => '#',
            ],
            'seo' => [
                'author' => 'Arthkaira',
                'robots' => 'INDEX,FOLLOW',
                'twitter_card' => 'summary_large_image',
                'pages' => [
                    'home' => [
                        'title' => 'Arthkaira - AI Automation & Digital Growth Agency Australia',
                        'description' => "Arthkaira is Australia's leading AI automation and digital marketing agency. We deliver intelligent IT solutions, marketing automation, and digital growth strategies for Australian businesses.",
                        'keywords' => 'AI automation Australia, digital marketing agency Australia, IT solutions Sydney Melbourne, artificial intelligence business automation, digital growth agency, AI-powered marketing, machine learning solutions Australia, Arthkaira',
                        'canonical_path' => '/',
                        'og_title' => 'Arthkaira - AI Automation & Digital Growth Agency Australia',
                        'og_description' => 'Leading AI automation and marketing solutions for Australian businesses.',
                        'og_image' => '/assets/img/og/home.jpg',
                        'twitter_title' => 'Arthkaira - AI Automation Australia',
                        'twitter_description' => 'AI-powered growth and automation solutions.',
                        'twitter_image' => '/assets/img/og/home.jpg',
                    ],
                    'about' => [
                        'title' => 'About | Arthkaira - AI Automation & Digital Growth Agency Australia',
                        'description' => "Arthkaira is Australia's leading AI automation and digital marketing agency. We deliver intelligent IT solutions, marketing automation, and digital growth strategies for Australian businesses.",
                        'keywords' => 'AI automation Australia, digital marketing agency Australia, IT solutions Sydney Melbourne, artificial intelligence business automation, digital growth agency, AI-powered marketing, machine learning solutions Australia, Arthkaira',
                        'canonical_path' => '/about',
                        'og_title' => 'About | Arthkaira - AI Automation & Digital Growth Agency Australia',
                        'og_description' => 'Learn more about Arthkaira, our AI automation expertise, and digital growth solutions for Australian businesses.',
                        'og_image' => '/assets/img/og/home.jpg',
                        'twitter_title' => 'About Arthkaira - AI Automation Australia',
                        'twitter_description' => 'Meet Arthkaira and discover our AI-powered growth approach.',
                        'twitter_image' => '/assets/img/og/home.jpg',
                    ],
                ],
            ],
            'schema' => [
                'organization_type' => 'Organization',
                'search_path' => '/search?q={search_term_string}',
                'price_range' => '$$',
            ],
        ];

        return $details;
    }
}

if (!function_exists('vc_cmpy_get')) {
    function vc_cmpy_get(string $path, $default = null)
    {
        $value = vc_cmpy_details();

        foreach (explode('.', $path) as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
                continue;
            }

            return $default;
        }

        return $value;
    }
}

if (!function_exists('vc_cmpy_has_public_url')) {
    function vc_cmpy_has_public_url($url): bool
    {
        if (!is_string($url)) {
            return false;
        }

        $url = trim($url);

        if ($url === '' || $url === '#') {
            return false;
        }

        return (bool) preg_match('#^https?://#i', $url);
    }
}

if (!function_exists('vc_cmpy_url')) {
    function vc_cmpy_url(string $pathOrUrl = ''): string
    {
        $website = rtrim((string) vc_cmpy_get('brand.website', ''), '/');

        if ($pathOrUrl === '') {
            return $website;
        }

        if (preg_match('#^https?://#i', $pathOrUrl)) {
            return $pathOrUrl;
        }

        if ($pathOrUrl[0] !== '/') {
            $pathOrUrl = '/' . $pathOrUrl;
        }

        return $website . $pathOrUrl;
    }
}

if (!function_exists('vc_cmpy_same_as')) {
    function vc_cmpy_same_as(): array
    {
        $sameAs = [];
        $socialLinks = vc_cmpy_get('social', []);

        if (!is_array($socialLinks)) {
            return $sameAs;
        }

        foreach ($socialLinks as $url) {
            if (vc_cmpy_has_public_url($url)) {
                $sameAs[] = $url;
            }
        }

        return array_values(array_unique($sameAs));
    }
}

if (!function_exists('vc_cmpy_branch_summary')) {
    function vc_cmpy_branch_summary(): string
    {
        $summary = (string) vc_cmpy_get('contact.address_summary', '');

        if ($summary !== '') {
            return $summary;
        }

        $branches = vc_cmpy_get('branches', []);

        if (!is_array($branches)) {
            return '';
        }

        $labels = [];

        foreach ($branches as $branch) {
            if (is_array($branch) && !empty($branch['label'])) {
                $labels[] = $branch['label'];
            }
        }

        return implode(' | ', $labels);
    }
}

if (!function_exists('vc_cmpy_primary_branch')) {
    function vc_cmpy_primary_branch(): array
    {
        $branches = vc_cmpy_get('branches', []);

        if (!is_array($branches)) {
            return [];
        }

        foreach ($branches as $branch) {
            if (is_array($branch)) {
                return $branch;
            }
        }

        return [];
    }
}

if (!function_exists('vc_cmpy_primary_phone')) {
    function vc_cmpy_primary_phone(): array
    {
        $numbers = vc_cmpy_get('contact.numbers', []);

        if (!is_array($numbers)) {
            return [];
        }

        foreach ($numbers as $number) {
            if (is_array($number) && (($number['type'] ?? '') === 'primary')) {
                return $number;
            }
        }

        return isset($numbers[0]) && is_array($numbers[0]) ? $numbers[0] : [];
    }
}

if (!function_exists('vc_cmpy_primary_email')) {
    function vc_cmpy_primary_email(): array
    {
        $emails = vc_cmpy_get('contact.emails', []);

        if (!is_array($emails)) {
            return [];
        }

        foreach ($emails as $email) {
            if (is_array($email) && (($email['type'] ?? '') === 'primary')) {
                return $email;
            }
        }

        return isset($emails[0]) && is_array($emails[0]) ? $emails[0] : [];
    }
}

if (!function_exists('vc_cmpy_page_meta')) {
    function vc_cmpy_page_meta(string $pageKey): array
    {
        $defaults = [
            'author' => (string) vc_cmpy_get('seo.author', vc_cmpy_get('company.name', '')),
            'robots' => (string) vc_cmpy_get('seo.robots', 'INDEX,FOLLOW'),
            'canonical_path' => '/',
            'og_type' => 'website',
            'og_image' => (string) vc_cmpy_get('brand.og_default_image', ''),
            'twitter_card' => (string) vc_cmpy_get('seo.twitter_card', 'summary_large_image'),
            'twitter_image' => (string) vc_cmpy_get('brand.og_default_image', ''),
        ];

        $pageMeta = vc_cmpy_get('seo.pages.' . $pageKey, []);
        $pageMeta = is_array($pageMeta) ? $pageMeta : [];
        $meta = array_merge($defaults, $pageMeta);

        $meta['site_name'] = (string) vc_cmpy_get('brand.site_name', vc_cmpy_get('company.name', ''));
        $meta['canonical'] = vc_cmpy_url((string) ($meta['canonical_path'] ?? '/'));
        $meta['og_url'] = vc_cmpy_url((string) ($meta['og_url_path'] ?? $meta['canonical_path'] ?? '/'));
        $meta['og_image'] = vc_cmpy_url((string) ($meta['og_image'] ?? ''));
        $meta['twitter_image'] = vc_cmpy_url((string) ($meta['twitter_image'] ?? $meta['og_image']));

        return $meta;
    }
}

if (!function_exists('vc_cmpy_organization_schema')) {
    function vc_cmpy_organization_schema(): array
    {
        $companyName = (string) vc_cmpy_get('company.name', '');
        $primaryBranch = vc_cmpy_primary_branch();
        $primaryPhone = vc_cmpy_primary_phone();
        $primaryEmail = vc_cmpy_primary_email();
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => (string) vc_cmpy_get('schema.organization_type', 'Organization'),
            'name' => $companyName,
            'alternateName' => (string) vc_cmpy_get('company.legal_name', $companyName),
            'url' => vc_cmpy_url(),
            'logo' => vc_cmpy_url((string) vc_cmpy_get('brand.logo_url', '')),
            'description' => (string) vc_cmpy_get('company.short_description', ''),
            'slogan' => (string) vc_cmpy_get('company.tagline', ''),
            'areaServed' => [
                '@type' => 'Country',
                'name' => (string) vc_cmpy_get('contact.country', vc_cmpy_get('company.service_area', '')),
            ],
            'sameAs' => vc_cmpy_same_as(),
        ];

        if (!empty($primaryPhone['label'])) {
            $schema['telephone'] = $primaryPhone['label'];
        }

        if (!empty($primaryEmail['label'])) {
            $schema['email'] = $primaryEmail['label'];
        }

        if (!empty($primaryBranch)) {
            $schema['address'] = [
                '@type' => 'PostalAddress',
                'streetAddress' => (string) ($primaryBranch['street_address'] ?? ''),
                'addressLocality' => (string) ($primaryBranch['locality'] ?? ''),
                'addressRegion' => (string) ($primaryBranch['region'] ?? ''),
                'postalCode' => (string) ($primaryBranch['postal_code'] ?? ''),
                'addressCountry' => (string) ($primaryBranch['country'] ?? ''),
            ];
        }

        $contactPoints = [];
        $numbers = vc_cmpy_get('contact.numbers', []);

        if (is_array($numbers)) {
            foreach ($numbers as $number) {
                if (!is_array($number) || empty($number['label'])) {
                    continue;
                }

                $contactPoints[] = [
                    '@type' => 'ContactPoint',
                    'telephone' => $number['label'],
                    'contactType' => ucfirst((string) ($number['type'] ?? 'customer support')),
                    'areaServed' => (string) vc_cmpy_get('contact.country', vc_cmpy_get('company.service_area', '')),
                    'availableLanguage' => ['en', 'hi'],
                ];
            }
        }

        if ($contactPoints !== []) {
            $schema['contactPoint'] = $contactPoints;
        }

        return $schema;
    }
}

if (!function_exists('vc_cmpy_website_schema')) {
    function vc_cmpy_website_schema(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => (string) vc_cmpy_get('brand.site_name', vc_cmpy_get('company.name', '')),
            'url' => vc_cmpy_url(),
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => vc_cmpy_url((string) vc_cmpy_get('schema.search_path', '/search?q={search_term_string}')),
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }
}

if (!function_exists('vc_cmpy_service_schema')) {
    function vc_cmpy_service_schema(string $pageKey = 'home'): array
    {
        $meta = vc_cmpy_page_meta($pageKey);

        return [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => (string) vc_cmpy_get('company.name', ''),
            'serviceType' => (string) vc_cmpy_get('company.service_type', ''),
            'description' => (string) ($meta['description'] ?? ''),
            'url' => (string) ($meta['canonical'] ?? vc_cmpy_url()),
            'provider' => [
                '@type' => (string) vc_cmpy_get('schema.organization_type', 'Organization'),
                'name' => (string) vc_cmpy_get('company.name', ''),
                'url' => vc_cmpy_url(),
            ],
            'areaServed' => [
                '@type' => 'Country',
                'name' => (string) vc_cmpy_get('contact.country', vc_cmpy_get('company.service_area', '')),
            ],
        ];
    }
}

if (!function_exists('vc_cmpy_breadcrumb_schema')) {
    function vc_cmpy_breadcrumb_schema(array $items): array
    {
        $listItems = [];

        foreach (array_values($items) as $index => $item) {
            $name = isset($item['name']) ? (string) $item['name'] : '';

            if ($name === '') {
                continue;
            }

            $listItem = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $name,
            ];

            if (!empty($item['item'])) {
                $listItem['item'] = vc_cmpy_url((string) $item['item']);
            }

            $listItems[] = $listItem;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $listItems,
        ];
    }
}
