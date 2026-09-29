# Lite Cookie Consent for WordPress

A lightweight, performance-first cookie consent plugin. It sets **Google Consent Mode v2** defaults before any tag loads, signals consent to **Google Tag Manager, GA4, Google Ads and Microsoft Clarity**, and can hold back **any other script** until the visitor agrees. Everything — colours, buttons, texts, links, layout, simple vs. complete-control mode — is configurable from *Settings → Cookie Consent*.

## Why it doesn't slow your site down

| What loads | Size (gzipped) | How |
|---|---|---|
| Consent Mode head script | ~0.8 KB | Inline at the very top of `<head>` (must run before GTM) |
| Banner markup + CSS | ~1.9 KB | Inline in the footer, hidden until needed |
| `lcc.min.js` | ~3.1 KB | One request, `defer`, cached |

No jQuery, no fonts, no third-party requests, nothing render-blocking, no server-side state — so it works with every page-cache plugin. All consent logic runs client-side from a single first-party cookie (`lcc_consent`).

## Installation

1. Run `bin/build.sh` (needs Node for minification) or download a release zip.
2. Upload `dist/lite-cookie-consent.zip` under *Plugins → Add New → Upload*, or copy the folder to `wp-content/plugins/`.
3. Activate and open *Settings → Cookie Consent*.

## Setup guides

### Google Tag Manager (recommended for everything)

1. **Integrations → GTM container ID**: enter `GTM-XXXXXXX`. The plugin prints the container right after the consent defaults, so the order is always correct. (You can also keep your existing snippet as long as it is output through `wp_head()`.)
2. Google tags (GA4, Google Ads, Floodlight) honour Consent Mode automatically – nothing to configure.
3. For non-Google tags, either
   * open the tag → *Advanced settings → Consent settings* and require `analytics_storage` or `ad_storage`, **or**
   * use the plugin's dataLayer events as triggers:

| Event | Fired when |
|---|---|
| `lcc_consent_update` | On every page view with a stored choice, and each time the visitor saves a choice. Carries `lcc_consent: { necessary, functional, analytics, marketing }` and `lcc_consent_source` (`stored`, `accept_all`, `reject_all`, `save`, `api`). |
| `lcc_consent_functional` / `lcc_consent_analytics` / `lcc_consent_marketing` | Once per page view for each granted category. Use as a *Custom Event* trigger. |

Tip: create a Data Layer Variable `lcc_consent.analytics` to use consent state in trigger conditions.

### GA4 and Microsoft Clarity without GTM

Enter the GA4 measurement ID and/or Clarity project ID under *Integrations*. Choose a **tag loading strategy**:

* **Consent Mode** (default, Google's recommendation): tags load immediately but stay cookieless until consent, so Google can model conversions.
* **Strict**: GTM, GA4 and Clarity are not loaded at all until the relevant category is granted.

Consent is always passed to Clarity through `clarity("consent")` / `clarity("consentv2", …)`, whether Clarity is loaded by the plugin, by GTM or by another plugin. Turn on *Require cookie consent* in your Clarity project settings.

### Any other tracker (Meta Pixel, Hotjar, LinkedIn, chat widgets…)

Three options, from simplest to most flexible:

1. **Paste it** into the matching box under *Integrations → Custom scripts per category*. The plugin prints it in `<head>` as `type="text/plain"` and executes it once the category is granted.
2. **Auto-block**: turn on *Auto-block known tracking scripts*. The front-end HTML is scanned for well-known trackers printed by your theme or other plugins (gtag.js, Clarity, Hotjar, Meta, LinkedIn, TikTok, Pinterest, HubSpot, Microsoft Ads, Intercom, Tawk, …) and they are held back until consent. Add your own patterns as `needle|category`, or use the `lcc_autoblock_patterns` filter. GTM itself is never blocked; add `data-lcc-ignore` to a script that must be left alone.
3. **Mark it up** yourself:

```html
<script type="text/plain" data-lcc="analytics" src="https://example.com/tracker.js"></script>
<script type="text/plain" data-lcc="marketing">/* inline pixel code */</script>
<iframe data-lcc="marketing" data-lcc-src="https://www.youtube.com/embed/…" width="560" height="315"></iframe>
```

Blocked iframes get a placeholder with a button that opens the preferences. `data-lcc="analytics,marketing"` means "either category".

### Letting visitors change their mind

* The floating *Cookie settings* button (position and label configurable).
* Shortcode: `[lcc_settings_link text="Cookie settings"]`.
* Any link to `#lcc-settings`, e.g. in a footer menu.
* `?lcc_show=1` on any URL opens the preferences (handy for previewing).

## Consent categories & Consent Mode mapping

| Category | Consent Mode signals |
|---|---|
| Necessary | `security_storage: granted` (always) |
| Functional | `functionality_storage`, `personalization_storage` |
| Analytics | `analytics_storage` |
| Marketing | `ad_storage`, `ad_user_data`, `ad_personalization` |

Disabling the Functional category treats it as strictly necessary (always granted). Disabling Analytics or Marketing keeps them denied.

## JavaScript API

```js
LCC.getConsent();            // { necessary, functional, analytics, marketing } or null
LCC.isGranted('analytics');  // boolean
LCC.openPreferences();
LCC.acceptAll(); LCC.rejectAll(); LCC.save({ analytics: true });
LCC.reset();                 // forget the stored choice and show the banner
LCC.on('consent', state => …);           // or window.addEventListener('lcc:consent', e => e.detail)
LCC.on('ready', state => …);
```

## PHP hooks

| Hook | Purpose |
|---|---|
| `lcc_settings` (filter) | Change merged settings at runtime, e.g. translate texts per language for WPML/Polylang. |
| `lcc_should_load` (filter) | Return `false` to disable the banner on a request. |
| `lcc_autoblock_patterns` (filter) | Add/remove auto-block patterns (`regex => category`). |
| `lcc_js_config` / `lcc_head_config` (filters) | Adjust the front-end / head-script config. |
| `lcc_settings_schema` (filter) | Add settings fields. |

## Other behaviour worth knowing

* **Withdrawing consent** deletes the known cookies of that category (`_ga*`, `_clck`, `_fbp`, `_gcl_*`, …) and reloads the page (configurable) because scripts that already ran cannot be unloaded.
* **Global Privacy Control**: when the browser sends the GPC signal, *Accept all* keeps marketing off; visitors can still enable it manually.
* **Consent version**: bump the number under *Advanced* to re-ask everyone after you change your policy.
* **Policy pages**: the banner is not shown on the cookie/privacy policy pages so visitors can read them first.
* **WP Consent API**: consent is forwarded to `wp_set_consent()` when the WP Consent API plugin is active.

## Development

```
php -l includes/*.php         # lint
bin/build.sh                  # minify JS + build dist/lite-cookie-consent.zip
```

Front-end code lives in `assets/js/lcc.js` and `assets/css/lcc.css`; the Consent Mode head script is generated in `includes/class-lcc-frontend.php`.

## License

GPL-2.0-or-later.
