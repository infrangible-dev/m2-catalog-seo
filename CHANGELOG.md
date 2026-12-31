# Changelog

## 2.5.0

### Added

- Robots (Search Engine Optimization) of products, categories and CMS pages: an own value for the robots of search
  engines, for example `NOINDEX,FOLLOW`, instead of the default of the store view. For products and categories it can
  be set per store view.
- Products, categories and CMS pages with `NOINDEX` are left out of the sitemap of Infrangible Sitemap.

## 2.4.0

### Added

- Check of the structured data of products like Google for merchant listings and product snippets: critical problems
  (no name, image, offer, price or currency, a price of zero) and warnings (description, global identifier,
  availability, shipping details, return policy, and with reviews in the shop rating and reviews). Products are
  checked every night, after they were saved in the admin, with the button "Check Now" and with
  `bin/magento catalog:seo:check`.
- Message of the admin with the numbers of products with problems, and the report Reports > Marketing > Structured
  Data with the problems of every product and how to solve them (permission `Infrangible_CatalogSeo::structured_data`).
- Requires `magento/module-backend` and `symfony/console`.

## 2.3.0

### Added

- Shipping Details (Rich Snippets): the offer of products has `shippingDetails` with the shipping rate of the setting
  (else the price of the active carrier Flat Rate), the shipping countries (else the allowed countries of the store)
  and the minimum and maximum handling and transit days.
- Return Policy (Rich Snippets): the offer of products has `hasMerchantReturnPolicy` with returns within a number of
  days, without time limit or not permitted, the return method, the return fees and the countries.
- Default Value of brand and manufacturer (Rich Snippets): the value for products whose attributes have none.
- Products without description get their meta description, else the text of the template "Product Meta Description"
  as description of the structured data.

### Changed

- With the structured data of products, product pages have no microdata of the Luma theme (`schema.org/Product` on
  the body, `schema.org/Offer` on the price): Google read it as a second product without availability and
  description. The main image is only added to that microdata without the structured data of products.
- Requires `magento/module-directory` for the countries of the settings.

## 2.2.0

### Added

- Products without description get the text of the template "Product Meta Description" as description in `llms.txt`,
  `llms-full.txt` and the Markdown versions of Infrangible AI Visibility (observer of the event
  `infrangible_aivisibility_product_description`).

## 2.1.0

### Added

- Product Meta Title and Product Meta Description (Page): templates for the meta title and description of products
  without their own, with placeholders `{{code}}` for the values of attributes (labels of options, several options
  joined with commas) and sections in square brackets that are left out if one of their placeholders has no value.
- Dimension Unit (Rich Snippets): numeric depth, height and width are values with this unit (mm, cm, m, in or ft)
  instead of texts.
- The Open Graph description of product pages falls back to the meta description of the page; Magento's template
  only shows the short description and left the tag empty without one. Magento's block of the Open Graph tags of
  products uses the template `Infrangible_CatalogSeo::product/view/open-graph.phtml`.

### Changed

- The attribute settings of the product properties save the code of the attribute instead of its ID, so that the
  settings stay valid in other installations of the shop (for example in `app/etc/config.php`). A data patch converts
  saved IDs; IDs in settings still work.
- Requires `infrangible/m2-core` 5.0.9 for the labels of multiselect attributes.

### Fixed

- The description of Open Graph and Twitter Card falls back to the meta description of the page before the default
  description of the store, for products without short description and categories without description (for example
  a meta description that another module sets).
- Multiselect attributes of product properties had no value (fixed in `infrangible/m2-core` 5.0.9).

## 2.0.0

### Breaking changes

- Requires Magento 2.4.6 or newer and PHP 8.1 or newer. Magento 2.3 to 2.4.5 and PHP 7.1 to 8.0 are no longer
  supported; use version 1.x for these.
- Requires `infrangible/m2-core` 5.0.8, `infrangible/m2-foundation` 3.0, `infrangible/m2-sitemap` 3.0,
  `fewedev/base` 2.4, the Magento modules Catalog, Cms, Config, ConfigurableProduct, Eav, GroupedProduct, Review and
  Store, and the PHP extension `mbstring`.
- The login popup of guests is no longer hidden when "Enable Autocomplete on login/forgot password forms" is off; the
  plugin on `Magento\Customer\Block\Account\AuthenticationPopup` was removed.
- The block `Head` only prepares the data for its template; the structured data is built by
  `Model\StructuredData\Website`, `Organization`, `Product`, `ProductAttributes` and `Reviews`. Templates that override
  `Infrangible_CatalogSeo::head.phtml` have to be adapted.
- The plugins only apply to the storefront (`etc/frontend/di.xml`); before, the title limit also shortened the titles of
  the admin.
- Offers of composite products without "Aggregate Offer" have no `minPrice` and `maxPrice` any more, which schema.org
  does not define for offers. Bundle products with "Aggregate Offer" get the lowest and highest price without an offer
  per selection.

### Added

- Products always have a name (required by Google); the setting Name only chooses the attribute.
- Brand and manufacturer are things with a name, the weight is a value with unit (kilograms or pounds of the locale
  settings), reviews have a person as author, the review text as `reviewBody` and the average of their votes as
  rating.
- The website has the name of the store; the organization falls back to the default title as name.
- Open Graph and Twitter Card tags of CMS and other pages use their own title, description and URL instead of those
  of the home page.
- Translations into 24 locales.

### Fixed

- The structured data contained HTML entities (for example `&amp;`) instead of the characters.
- Meta tags and the image of the product microdata are escaped.
- Prices are the final prices in the currency of the store with tax like in the catalog; before, they were base prices
  without tax, labeled with the currency of the store.
- The availability of variants, products of grouped products and selections came from the parent product.
- Bundle products in grouped products got the prices of the grouped product, and the highest price of grouped products
  was the sum of all prices.
- Configurable products without variants and grouped products without products caused an error.
- The title limit shortened the title with prefix and suffix and saved it as title, so prefix and suffix were added
  twice and appeared in the heading of the page. The meta title had a limit of 150 characters without setting.
- Titles and descriptions are shortened at the end of a word and count characters, not bytes.
- The canonical link of CMS pages caused an error for pages without URL.
- The search action of the website had a double slash in its URL.
- The categories of the product only come from the category tree of its store.
- The attribute fields of Description depended on Color in the configuration.
- The URL of the product image pointed to a missing file for products without image.
- Empty properties of the organization (for example without email) are left out; the Twitter account gets its @.
- The PageMap of the sitemap has no empty documents.
