# Vendored libraries

Copied here so the site works with no network at all — no CDN, no hotlinking,
no build step. Each one keeps its own licence file, unmodified.

| Folder | Package | Version | Licence |
| --- | --- | --- | --- |
| `bootstrap/` | [Bootstrap](https://getbootstrap.com) (css + js bundle, includes Popper) | 5.3.3 | MIT — `bootstrap/LICENSE` |
| `jquery/` | [jQuery](https://jquery.com) | 3.7.1 | MIT — `jquery/LICENSE.txt` |
| `bootstrap-icons/` | [Bootstrap Icons](https://icons.getbootstrap.com) (font builds) | 1.11.3 | MIT — `bootstrap-icons/LICENSE` |

Provenance: installed from the npm registry
(`npm install bootstrap@5.3.3 jquery@3.7.1 bootstrap-icons@1.11.3`) and the
`dist`/`font` files copied byte for byte. The `.map` files are kept because the
CSS and JS reference them; they are not served to visitors in any special way.

Updating: change the versions above, re-run that npm command in a scratch
folder, copy the same files again, and check the licences are still MIT.
