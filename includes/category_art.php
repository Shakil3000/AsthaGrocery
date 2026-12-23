<?php
/**
 * Astha Grocery - Cohesive 2D Duotone Flat-Vector SVG Icons
 * Zero external image requests; retina-sharp for Trust KPIs & Category cards.
 */

declare(strict_types=1);

/** Return a 2D duotone flat-vector SVG icon for the 4 Trust Strip KPIs. */
function trust_svg_icon(string $key): string
{
    $icons = [
        'fresh' => '<svg viewBox="0 0 48 48" width="28" height="28" fill="none" aria-hidden="true">'
            . '<circle cx="24" cy="24" r="18" fill="#DCFCE7"/>'
            . '<path d="M16 33c0-10 7-19 20-20-1 13-9 20-20 20Z" fill="#1E8E3E"/>'
            . '<path d="M15 34c4-5 9-9 16-14" stroke="#ECFDF5" stroke-width="2.4" stroke-linecap="round"/>'
            . '<circle cx="33" cy="14" r="2.2" fill="#FDE68A"/>'
            . '</svg>',
        'delivery' => '<svg viewBox="0 0 48 48" width="28" height="28" fill="none" aria-hidden="true">'
            . '<rect x="6" y="15" width="22" height="17" rx="3" fill="#0E5A32"/>'
            . '<path d="M28 20h7l6 6v6H28V20Z" fill="#1E8E3E"/>'
            . '<path d="M31 23h4l3.5 3.5V28H31v-5Z" fill="#DCFCE7"/>'
            . '<rect x="9" y="19" width="10" height="3" rx="1.5" fill="#FDE68A"/>'
            . '<circle cx="15" cy="34" r="4.5" fill="#0F291E"/><circle cx="15" cy="34" r="2" fill="#FFFFFF"/>'
            . '<circle cx="34" cy="34" r="4.5" fill="#0F291E"/><circle cx="34" cy="34" r="2" fill="#FFFFFF"/>'
            . '</svg>',
        'cod' => '<svg viewBox="0 0 48 48" width="28" height="28" fill="none" aria-hidden="true">'
            . '<path d="M24 6 9 12v11c0 9.5 6.4 16.3 15 19 8.6-2.7 15-9.5 15-19V12L24 6Z" fill="#0E5A32"/>'
            . '<path d="M24 10 13 14.5v8.3c0 7.1 4.6 12.2 11 14.3 6.4-2.1 11-7.2 11-14.3v-8.3L24 10Z" fill="#1E8E3E"/>'
            . '<circle cx="24" cy="24" r="7.5" fill="#F58216"/>'
            . '<path d="m20.5 24 2.4 2.5 5-5" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>'
            . '</svg>',
        'returns' => '<svg viewBox="0 0 48 48" width="28" height="28" fill="none" aria-hidden="true">'
            . '<rect x="12" y="14" width="24" height="21" rx="4" fill="#0E5A32"/>'
            . '<path d="M12 20h24v3H12z" fill="#1E8E3E"/>'
            . '<path d="M21 14v9l3-2 3 2v-9" fill="#FDE68A"/>'
            . '<path d="M11 14a16 16 0 0 1 25-2" stroke="#F58216" stroke-width="2.6" stroke-linecap="round"/>'
            . '<path d="M36 7v6h-6" stroke="#F58216" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>'
            . '<path d="M37 34a16 16 0 0 1-25 2" stroke="#1E8E3E" stroke-width="2.6" stroke-linecap="round"/>'
            . '<path d="M12 41v-6h6" stroke="#1E8E3E" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>'
            . '</svg>',
    ];

    return $icons[$key] ?? $icons['fresh'];
}

/** Return a real category photo (if placed in assets/images/theme/) or crisp 2D SVG fallback. */
function category_2d_art(string $slug): string
{
    $safeSlug = preg_replace('/[^a-z0-9\-]/i', '', $slug) ?? '';
    if ($safeSlug !== '') {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $relPath = 'assets/images/theme/cat-' . $safeSlug . '.' . $ext;
            if (is_file(APP_ROOT . '/' . $relPath)) {
                return '<img src="' . e(url($relPath)) . '" alt="" loading="lazy" class="category-photo">';
            }
        }
    }

    $arts = [
        'fresh-fruits' => '<svg viewBox="0 0 64 64" width="44" height="44" fill="none" aria-hidden="true">'
            . '<ellipse cx="32" cy="54" rx="18" ry="4" fill="#0E5A32" opacity="0.1"/>'
            . '<path d="M32 18c0-5 4-9 10-9-1 6-4 9-10 9Z" fill="#1E8E3E"/>'
            . '<path d="M31 20v-7" stroke="#5C4033" stroke-width="3" stroke-linecap="round"/>'
            . '<path d="M32 22c-6-4-16-2-18 8-2 11 6 22 14 22 2 0 3-1 4-1s2 1 4 1c8 0 16-11 14-22-2-10-12-12-18-8Z" fill="#EF4444"/>'
            . '<path d="M22 28c-3 4-3 10-1 14" stroke="#FCA5A5" stroke-width="3" stroke-linecap="round" opacity="0.75"/>'
            . '<circle cx="44" cy="40" r="10" fill="#F59E0B"/>'
            . '<circle cx="41" cy="37" r="3" fill="#FDE68A" opacity="0.65"/>'
            . '</svg>',
        'vegetables' => '<svg viewBox="0 0 64 64" width="44" height="44" fill="none" aria-hidden="true">'
            . '<ellipse cx="32" cy="54" rx="19" ry="4" fill="#0E5A32" opacity="0.1"/>'
            . '<path d="M28 34h8l-2 17h-4l-2-17Z" fill="#86EFAC"/>'
            . '<circle cx="23" cy="27" r="10" fill="#15803D"/>'
            . '<circle cx="41" cy="27" r="10" fill="#16A34A"/>'
            . '<circle cx="32" cy="20" r="11" fill="#22C55E"/>'
            . '<circle cx="28" cy="17" r="3" fill="#BBF7D0" opacity="0.7"/>'
            . '<path d="M40 43 52 34c3-2 6 2 3 5L42 50c-3 2-5-4-2-7Z" fill="#F97316"/>'
            . '<path d="M51 35c1-4 4-6 7-5-1 3-3 5-7 5Z" fill="#15803D"/>'
            . '</svg>',
        'dairy-eggs' => '<svg viewBox="0 0 64 64" width="44" height="44" fill="none" aria-hidden="true">'
            . '<ellipse cx="32" cy="54" rx="19" ry="4" fill="#0E5A32" opacity="0.1"/>'
            . '<rect x="14" y="13" width="21" height="39" rx="4" fill="#E0F2FE"/>'
            . '<path d="M14 23h21v25a4 4 0 0 1-4 4H18a4 4 0 0 1-4-4V23Z" fill="#FFFFFF"/>'
            . '<rect x="14" y="29" width="21" height="10" fill="#38BDF8" opacity="0.85"/>'
            . '<rect x="17" y="9" width="15" height="6" rx="2" fill="#0E5A32"/>'
            . '<ellipse cx="44" cy="40" rx="10" ry="12.5" fill="#FDE68A"/>'
            . '<ellipse cx="44" cy="40" rx="9" ry="11.5" fill="#F59E0B" opacity="0.22"/>'
            . '<path d="M40 34c1.5-2 3.5-3 5.5-2.5" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round"/>'
            . '</svg>',
        'rice-dal-oil' => '<svg viewBox="0 0 64 64" width="44" height="44" fill="none" aria-hidden="true">'
            . '<ellipse cx="32" cy="54" rx="20" ry="4" fill="#0E5A32" opacity="0.1"/>'
            . '<path d="M13 30c0-3 2-5 5-5h16c3 0 5 2 5 5v18a4 4 0 0 1-4 4H17a4 4 0 0 1-4-4V30Z" fill="#D97706"/>'
            . '<path d="M17 31h18v16a2 2 0 0 1-2 2H19a2 2 0 0 1-2-2V31Z" fill="#FEF3C7"/>'
            . '<path d="M21 25v-5a5 5 0 0 1 10 0v5" fill="#B45309"/>'
            . '<path d="M26 35c-2.5 2-4 4.5-4 7h8c0-2.5-1.5-5-4-7Z" fill="#15803D"/>'
            . '<rect x="40" y="21" width="13" height="31" rx="4" fill="#F59E0B"/>'
            . '<rect x="43" y="13" width="7" height="9" rx="2" fill="#0E5A32"/>'
            . '<rect x="42" y="30" width="9" height="9" rx="2" fill="#FEF3C7"/>'
            . '</svg>',
        'spices-pantry' => '<svg viewBox="0 0 64 64" width="44" height="44" fill="none" aria-hidden="true">'
            . '<ellipse cx="32" cy="54" rx="18" ry="4" fill="#0E5A32" opacity="0.1"/>'
            . '<rect x="19" y="18" width="26" height="34" rx="6" fill="#FED7AA"/>'
            . '<rect x="22" y="26" width="20" height="22" rx="4" fill="#EA580C"/>'
            . '<rect x="23" y="11" width="18" height="8" rx="3" fill="#0E5A32"/>'
            . '<rect x="25" y="31" width="14" height="10" rx="2" fill="#FFFFFF"/>'
            . '<path d="M28 36h8" stroke="#EA580C" stroke-width="2.4" stroke-linecap="round"/>'
            . '<circle cx="25" cy="22" r="2" fill="#FFFFFF" opacity="0.8"/>'
            . '</svg>',
        'snacks-drinks' => '<svg viewBox="0 0 64 64" width="44" height="44" fill="none" aria-hidden="true">'
            . '<ellipse cx="32" cy="54" rx="18" ry="4" fill="#0E5A32" opacity="0.1"/>'
            . '<path d="M16 26h26v14a12 12 0 0 1-12 12h-2a12 12 0 0 1-12-12V26Z" fill="#7C3AED"/>'
            . '<path d="M42 29h4a5 5 0 0 1 0 10h-4" stroke="#7C3AED" stroke-width="4" stroke-linecap="round"/>'
            . '<rect x="20" y="28" width="18" height="5" rx="2.5" fill="#DDD6FE"/>'
            . '<path d="M24 20c0-3 2-3 2-6M30 20c0-3 2-3 2-6M36 20c0-3 2-3 2-6" stroke="#1E8E3E" stroke-width="2.4" stroke-linecap="round"/>'
            . '<rect x="13" y="49" width="32" height="4" rx="2" fill="#4C1D95" opacity="0.35"/>'
            . '</svg>',
        'household-care' => '<svg viewBox="0 0 64 64" width="44" height="44" fill="none" aria-hidden="true">'
            . '<ellipse cx="32" cy="54" rx="18" ry="4" fill="#0E5A32" opacity="0.1"/>'
            . '<rect x="20" y="22" width="24" height="30" rx="6" fill="#0284C7"/>'
            . '<rect x="24" y="30" width="16" height="14" rx="3" fill="#E0F2FE"/>'
            . '<path d="M28 22v-6h8v6" fill="#0369A1"/>'
            . '<path d="M23 14h18l2-3H23v3Z" fill="#0E5A32"/>'
            . '<circle cx="14" cy="24" r="3" fill="#7DD3FC"/>'
            . '<circle cx="16" cy="15" r="2" fill="#38BDF8"/>'
            . '<circle cx="50" cy="20" r="3.2" fill="#7DD3FC"/>'
            . '<circle cx="32" cy="37" r="3.5" fill="#0284C7"/>'
            . '</svg>',
        'meat-fish' => '<svg viewBox="0 0 64 64" width="44" height="44" fill="none" aria-hidden="true">'
            . '<ellipse cx="32" cy="54" rx="20" ry="4" fill="#0E5A32" opacity="0.1"/>'
            . '<path d="M12 33c7-11 22-14 34-6l7-7v26l-7-7c-12 8-27 5-34-6Z" fill="#E11D48"/>'
            . '<path d="M12 33c7-6 18-8 26-3l-26 3Z" fill="#FDA4AF" opacity="0.45"/>'
            . '<path d="M25 25c3 5 3 11 0 16" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" opacity="0.8"/>'
            . '<circle cx="19" cy="31" r="2.2" fill="#FFFFFF"/>'
            . '<circle cx="19" cy="31" r="1.1" fill="#0F291E"/>'
            . '<path d="M33 20c2-5 6-7 9-6-1 4-4 6-9 6Z" fill="#FB7185"/>'
            . '</svg>',
    ];

    return $arts[$slug] ?? $arts['fresh-fruits'];
}
