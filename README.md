# Infrangible Catalog SEO

Adds structured data (rich snippets) for the website, the organization and products, Open Graph, Facebook and Twitter
Card tags, canonical links for the home page and CMS pages, meta titles and descriptions of products from templates,
limits for the length of titles and descriptions, and a PageMap for the sitemap of
[Infrangible Sitemap](https://www.infrangible.dev/modules/sitemap).

## Structured data

The data is added as JSON-LD (`<script type="application/ld+json">`) to the head of all pages:

- **WebSite**: base URL and name of the store, optionally with a search action that points to the search results.
- **Organization**: the shop as a store of a chosen schema.org type (for example ClothingStore), with name, logo,
  description, email, phone, address, opening hours, accepted currencies and payments, price range and profiles in
  social networks ("Same As"). Settings with several lines (for example opening hours) become lists.
- **Product** (product pages): name, SKU, URL, image, the categories of the product in the store, an offer with price,
  currency and availability, optionally with shipping details and return policy, the average rating and the approved
  reviews. Further properties (brand, manufacturer, model, MPN, GTIN, color, material, weight, dimensions,
  description) are read from attributes chosen per property, with a fallback attribute and then the attribute with the
  code of the property; brand and manufacturer can have a default value for products without one (for example the
  name of the shop or of the artist). The settings save the code of the attribute, so they can be locked in
  `app/etc/config.php` for all installations of a shop. Numeric dimensions get the unit of the setting "Dimension
  Unit". Products without description get their meta description, else the text of the template "Product Meta
  Description".

Prices are the final prices in the currency of the store, with or without tax like in the catalog. Configurable and
grouped products get the lowest price of their variants or products; with "Aggregate Offer" they get the lowest and
the highest price with an offer per variant or product, bundle products the lowest and highest price of their
selections.

**Shipping details** (`shippingDetails` of the offer, for the merchant listings of Google): the shipping rate of the
setting, else the price of the carrier Flat Rate if it is active, the shipping countries (by default the allowed
countries of the store) and the handling and transit days. **Return policy** (`hasMerchantReturnPolicy`): returns
within a number of days (14 by default), without time limit or not permitted, the return method (by mail by default),
the return fees (paid by the customer by default) and the countries.

With the structured data of products, product pages have no microdata of the Luma theme (`itemscope` of
`schema.org/Product` on the body and of `schema.org/Offer` on the price), so that search engines find one product per
page instead of a second one without availability and description. Without it, the main image is added to that
microdata (`itemprop="image"`), whose gallery is built by JavaScript.

## Check of the structured data

The module checks the structured data of the products like Google does for merchant listings and product snippets,
so that problems show up in the admin before the Search Console reports them:

- **Critical problems** keep a product out of the rich results: no name, image, offer, price or currency, or a price
  of zero.
- **Warnings** are recommended fields that are missing: description, a global identifier (brand, GTIN or MPN),
  availability, shipping details and return policy of the offer, and, if the shop has reviews, rating and reviews.

The products with a page of their own are checked in every active store view, as on the product page, every night
(cron job `infrangible_catalogseo_check_structured_data` at 3:15), after a product was saved in the admin, with the
button "Check Now" of the report and with `bin/magento catalog:seo:check [--product <ID>]`, which lists the problems
and ends with 1 if there are critical ones.

- **Message** at the top of the admin: the numbers of products with critical problems and with warnings, with a link
  to the report.
- **Report** Reports > Marketing > Structured Data: the products with their problems in the words of the Search
  Console and how to solve them with the settings of the module.

## Meta tags

- **Open Graph**: type, title, description, URL and image (the logo) of category, CMS and other pages, and the name of
  the store. Magento adds the Open Graph tags of product pages itself; their description falls back to the meta
  description of the page for products without short description.
- **Facebook**: the app ID.
- **Twitter Card**: card type, the account of the shop, title, description and image (of the product on product
  pages, else the logo).
- **Canonical links** for the home page (the base URL of the store) and for CMS pages.
- **Product meta title and description** from templates, for products without their own: `{{code}}` stands for the
  value of the attribute with this code (the labels of options, several options joined with commas), text in square
  brackets is left out if one of its placeholders has no value. Sections can be nested. For example:

  ```text
  {{name}} – Original Painting[, {{width}} x {{height}} cm] | My Shop
  "{{name}}" by {{manufacturer}}[: {{technique}}[ on {{support}}]]. A unique piece.
  ```

- **Robots** of single pages: products, categories (both per store view) and CMS pages have the field "Robots" in their
  section "Search Engine Optimization", for example to keep a page out of the search results with `NOINDEX,FOLLOW`.
  Without a value, the default of the store view applies (Content > Design > Configuration > Search Engine Robots).
- **Titles and descriptions**: the page title, the meta title and the meta description are shortened to a maximum
  length, at the end of a word. The heading of the page stays complete.

## AI visibility

With [Infrangible AI Visibility](https://www.infrangible.dev/modules/ai-visibility), products without description get
the text of the template "Product Meta Description" as description in `llms.txt`, `llms-full.txt` and their Markdown
versions.

## Sitemap

With [Infrangible Sitemap](https://www.infrangible.dev/modules/sitemap), the URLs of products, categories and CMS pages
get a PageMap with the title and, for products, the rating in half stars. Pages with the robots `NOINDEX` are left out.

## Configuration

Stores > Configuration > Infrangible Solutions > Search Engine Optimizations:

- **Page**: maximum lengths of title and description (70 and 150 characters by default, empty or 0 for no limit),
  canonical links for the home page and CMS pages, the templates of the product meta title and description (empty by
  default: Magento's meta title and description).
- **Rich Snippets**: Website (on by default) with Search Action, Organization with its properties, Product (on by
  default) with Aggregate Offer, Aggregate Rating (optionally on a scale of 0 to 100), Reviews and a Yes/No, an
  attribute and a fallback attribute per further property (brand and manufacturer also a default value), the unit of
  the dimensions, Shipping Details (rate, countries, minimum and maximum handling and transit days) and Return Policy
  (returns, days, method, fees, countries).
- **Open Graph**, **Facebook**, **Twitter Card**, **Sitemap**: off by default.

The report of the check needs the permission Reports > Marketing > Structured Data.

## Hyvä

Hyvä themes are supported without another module.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer
- A theme based on Luma, or a Hyvä theme

## Installation

```bash
composer require infrangible/m2-catalog-seo
bin/magento module:enable Infrangible_CatalogSeo
bin/magento setup:upgrade
bin/magento cache:flush
```

In production mode, also run `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy`.

## License

Infrangible Catalog SEO is licensed under the MIT License - see the LICENSE file for details.
