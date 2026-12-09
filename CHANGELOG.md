# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.1] - 2026-12-09

### Added
- Composer suggests `hryvinskyi/magento2-privacy-consent-gdpr-frontend`.

## [1.0.0] - 2026-11-30

### Added
- The page **My Account › Privacy Settings** shows a customer's requests with their status and dates. It offers forms
  to request a copy of their data, to delete or anonymise the account (the password and a confirmation are required)
  and to cancel a waiting request. Every action needs a signed-in session and the form key. The page, its navigation
  link and the download follow the store view the account belongs to, whichever store view the customer browses. The
  delay told before an erase or an anonymise is the one the account's website gives a request. A failed request is
  shown as not completed and cannot be cancelled. A locked account is signed out and sent to the login page.
- A download action streams the export archive to the signed-in customer and issues no download link.
- The package provides the storefront links that e-mails and download links use: the privacy page, the guest confirm
  and cancel pages and the archive download, each built for the request's store view.
- A guest request form, **Privacy requests**, is linked from the footer while the store view offers it, that is while
  both the privacy features and the guests' requests are on. It takes the order number, the order's e-mail address,
  the billing last name or postcode, and the request type. A matching and a non-matching claim lead to the same page,
  and a refused claim keeps only the order number and e-mail address for the form.
- The confirm and cancel pages serve the links of the guest e-mails. The link's token is kept in the session and the
  browser goes on to an address without it. That page names the request, with its type and when it was made, and offers
  one button; the post confirms or cancels the request. A confirm link of a request already confirmed offers nothing.
- The download link of an export archive serves customers and guests alike. A valid token streams the ZIP as a private
  attachment, and any other token answers page not found, in a page no cache keeps.
- Every guest page, redirect and download is kept out of search engines and caches and sends no `Referer`.
- Storefront failures are logged through the privacy log channel, with the exception's class and code only.
