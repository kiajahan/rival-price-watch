# Before a release

1. All tests pass on this computer, and GitHub Actions is green.
2. The new version is in `rival-price-watch.php` (twice), `readme.txt` (Stable tag and changelog) and the `.po` files. Then run `python tools/build_translations.py` and `python tools/build_changelog.py`.
3. The zip was built with `python tools/build-zip.py`, not packed by hand.
4. Screenshots, the demo GIF and the texts show what this version really does. Look at each picture in the README next to the real screen.
5. `python tools/check_docs.py --web` finds no broken links.
6. That zip, not the working folder, was installed on an empty WordPress with WooCommerce, following the README word for word, and the integration tests passed there.
7. Tag, publish the release and thank everyone who helped by name.
