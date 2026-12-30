# CompuWorld (rebuild)

A local WordPress and WooCommerce rebuild of [compuworld.me](https://www.compuworld.me/), made in December 2026 from the public website.

**This is a rebuild, not a backup of the original site.** It does not contain the original database, orders, customers, settings, or theme and plugin files.

**Built with:** WordPress, WooCommerce, PHP, JavaScript, CSS, MariaDB and Docker.

## What's inside

| Folder | What it is |
|---|---|
| `frontend/` | The WordPress theme: homepage, shop, product, contact, cart and all styling |
| `backend/` | The importer plugin: copies the public products, categories, brands, pages, posts and images into the local database |
| `setup/`, `setup.bat`, `docker-compose.yml` | Starts WordPress and a database on this computer and connects the two folders |

WordPress and WooCommerce themselves are downloaded during setup, so they are not in this repo.

## Run it with Docker (Windows)

1. Install and start [Docker Desktop](https://www.docker.com/products/docker-desktop/).
2. Double-click `setup.bat`.
3. Write down the admin password when it appears.
4. When it finishes, open <http://localhost:8088>. The admin area is at <http://localhost:8088/wp-admin>.

On Mac or Linux, run these from this folder:

```sh
docker compose up -d
docker compose exec -T wordpress sh -c "cd wp-content && mkdir -p uploads upgrade && chown www-data:www-data . themes plugins uploads upgrade"
docker compose run --rm cli sh /setup/setup.sh
```

If it stops halfway, run it again. It carries on from the same place.

## Run it without Docker

Use any empty local WordPress site, for example one made with [Local](https://localwp.com/).

1. Install and activate WooCommerce.
2. Copy `frontend` to `wp-content/themes/` and rename it `compuworld`. Activate it under Appearance > Themes.
3. Copy `backend` to `wp-content/plugins/` and rename it `compuworld-importer`. Activate it under Plugins.
4. Go to Tools > CompuWorld Import and press **Start import**.

## The import

- Setup downloads up to 500 images, spread across all categories, so not every product has a picture. For every image (about 1 GB), run `setup.bat all`. For another number, run `setup.bat 1000`.
- It only reads the live site, and it refuses to run on compuworld.me itself.
- Run it on an empty site. It replaces the menus, the homepage setting and the shop pages.
- To refresh prices and stock later, press **Import again** under Tools > CompuWorld Import. It updates products instead of adding copies. Products removed from the live site stay here.

## Different from the live site

- The live site uses the paid Electro theme. This one uses a new theme written to look the same, with none of Electro's code.
- Elementor pages arrive as finished HTML, so they can't be edited as Elementor blocks.
- Rank Math, LiteSpeed Cache, Jetpack, Google Listings & Ads, Chaty and Redux are not included. Neither are their settings.
- Wishlist and compare pages are kept as drafts, because they need plugins. An old copy of the homepage saved as `contact-v2-2` is skipped.
- Payment is cash on delivery only. Delivery is $5, or free over $100, as stated on the live site.
- Postcode is optional at checkout.
- The WordPress version is the newest one Docker offers. WooCommerce is fixed at 11.4.2, the live site's version in December 2026.

## Where to change things

- Homepage product rows: `cw_home_rows()` in `frontend/inc/home.php`
- Homepage text and tiles: `frontend/template-parts/`
- Footer: `frontend/footer.php`
- Homepage, contact and footer styling: `frontend/assets/site.css`
- Shop, product and header styling: `frontend/assets/shop.css`

## Ownership

This is not CompuWorld's official website or repository. The CompuWorld name, logo, text and product content belong to CompuWorld SARL and other brands to their owners. Please don't run the importer against the live shop without permission.
