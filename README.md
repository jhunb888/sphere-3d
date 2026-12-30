# Sphere 3D

A WordPress plugin that shows words, letters, images or icons on a rotating 3D sphere. By [Jhun Barredo](https://jhunb.com).

**[Live demo, download and setup guide](https://jhunb.com/plugins/sphere-3d/)**

- Real 3D: items are spread over a sphere, and nearer ones look bigger and clearer.
- Drag or swipe to turn it. It pauses on hover and keyboard focus.
- Links are ordinary HTML, so search engines and screen readers can read them.
- No JavaScript libraries and no outside requests.
- Stays still for visitors who ask their device to reduce motion.

## Install

1. In WordPress, go to Plugins > Add New > Upload Plugin and upload the zip.
2. Activate it.

## Use

Shortcode, with items separated by `;` and an optional link after `|`:

```
[sphere3d items="WordPress|https://wordpress.org;n8n|https://n8n.io;SEO" size="400" speed="normal" color="#222222"]
```

Settings > Sphere 3D sets the words (one per line, `Label | link | image address`), how many to show, text color, speed, sphere size, text size, background color (empty is clear) and a white backing for logos, with a preview. A shortcode can override any of these: `color`, `speed` (`off`, `slow`, `normal`, `fast`), `size`, `text`, `count`, `bg` (a color or `clear`), `logobg` (`yes`, `no`), `items`.

In Elementor, search for the **Sphere 3D** widget. It takes a label, link, icon or image for each item.

## Line format

`Label | link | image address`. Only the label is required.

| You want | Type this |
|---|---|
| A word | `SEO` |
| A word that links | `WordPress \| https://wordpress.org` |
| A logo | `GoHighLevel \| https://example.com/logo.png` |
| A logo that links | `GoHighLevel \| https://example.com/page/ \| https://example.com/logo.png` |

## If something goes wrong

If the sphere's output code fails, the sphere is hidden, the page still loads, and the site owner gets one email a day. If the browser script fails, visitors see a plain list. Problems that stop PHP from loading the plugin at all are handled by WordPress's own recovery mode.

## Author

Created by Jhun Barredo, https://jhunb.com. Copyright (C) 2026.

## Changes in 2.0

A rewrite of SphereCloud Elementor under a new name. The settings and shortcode are new, so spheres made with the old plugin need to be added again. The old self-hosted updater, integrity check and raw HTML icon field were removed.

## License

GPL-2.0-or-later
