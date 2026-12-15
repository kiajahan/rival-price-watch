"""Build languages/ files for Rival Price Watch.

Scans the plugin for translatable strings and writes:
  - rival-price-watch.pot          (template for translators)
  - rival-price-watch-fa_IR.po     (Persian, human-editable)
  - rival-price-watch-fa_IR.mo     (Persian, compiled)
  - rival-price-watch-fa_IR.l10n.php (Persian, fast format for WordPress 6.5+)

Then, for every other languages/rival-price-watch-<locale>.po (for example the
Arabic rival-price-watch-ar.po), it writes the matching .mo and .l10n.php so
WordPress can load that language. The .po file itself is not changed.

Adding a language:
  1. Copy rival-price-watch.pot to languages/rival-price-watch-<locale>.po
     (for example rival-price-watch-tr_TR.po) and translate it.
  2. Set "Language" and "Plural-Forms" in its header.
  3. Run this script. Strings that are missing or untranslated are listed and
     fall back to English; "#, fuzzy" entries are skipped.

Persian is the exception: its strings live in this script (FA, FA_PLURAL).

Run from anywhere:  python tools/build_translations.py
"""
import glob
import os
import re
import struct

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
DOMAIN = 'rival-price-watch'
LANG = os.path.join(ROOT, 'languages')

FA = {
    'Rival Price Watch': 'ردیاب قیمت رقبا',
    'Track competitor prices for your WooCommerce products. Add competitor product links, get daily price checks, price history and email alerts when a rival is cheaper.':
        'قیمت رقبا را برای محصولات ووکامرس خود دنبال کنید. لینک همین محصول در سایت رقبا را اضافه کنید تا قیمت‌ها هر روز بررسی شوند، تاریخچه قیمت ذخیره شود و هر وقت رقیبی ارزان‌تر شد ایمیل بگیرید.',
    'Rival Prices': 'قیمت رقبا',
    'Open': 'باز کردن',
    'Remove': 'حذف',
    'You are not allowed to do this.': 'شما اجازه انجام این کار را ندارید.',
    'Checking started. Large catalogues are checked in small batches in the background; refresh this page in a few minutes.':
        'بررسی شروع شد. فروشگاه‌های بزرگ در دسته‌های کوچک و در پس‌زمینه بررسی می‌شوند؛ چند دقیقه دیگر این صفحه را تازه کنید.',
    'Overview': 'نمای کلی',
    'Settings': 'تنظیمات',
    'Checking in progress: %d links left.': 'در حال بررسی: %d لینک مانده است.',
    'Next automatic check: %s': 'بررسی خودکار بعدی: %s',
    'Automatic checks are off.': 'بررسی خودکار خاموش است.',
    'Check all now': 'بررسی همه، همین حالا',
    'Show all products': 'نمایش همه محصولات',
    'Only where a rival is cheaper': 'فقط جایی که رقیب ارزان‌تر است',
    'No competitor links yet': 'هنوز لینک رقیبی اضافه نشده',
    'Open any product, find the "Rival prices" box, and paste the links of the same product on competitor sites. Prices are then checked automatically.':
        'یک محصول را باز کنید، کادر «قیمت رقبا» را پیدا کنید و لینک همین محصول را در سایت رقبا در آن بگذارید. از آن به بعد قیمت‌ها خودکار بررسی می‌شوند.',
    'Product': 'محصول',
    'Your price': 'قیمت شما',
    'Cheapest rival': 'ارزان‌ترین رقیب',
    'Difference': 'اختلاف',
    'All rivals': 'همه رقبا',
    'Last checked': 'آخرین بررسی',
    'Never': 'هرگز',
    'Check now': 'بررسی همین حالا',
    'Rival %s%% cheaper': 'رقیب %s٪ ارزان‌تر',
    'You are %s%% cheaper': 'شما %s٪ ارزان‌ترید',
    'Same price': 'قیمت برابر',
    'not checked yet': 'هنوز بررسی نشده',
    'out of stock': 'ناموجود',
    'no price found': 'قیمتی پیدا نشد',
    'error': 'خطا',
    '%s ago': '%s پیش',
    'Check prices': 'بررسی قیمت‌ها',
    'Uses WP-Cron, which runs when someone visits your site. On quiet sites, set up a real server cron job for exact timing.':
        'از WP-Cron استفاده می‌شود که با بازدید از سایت اجرا می‌شود. اگر سایت بازدید کمی دارد، برای زمان‌بندی دقیق یک کران‌جاب واقعی روی سرور تنظیم کنید.',
    'Email alerts': 'هشدار ایمیلی',
    'Email me when a competitor becomes cheaper than me': 'وقتی رقیبی از من ارزان‌تر شد به من ایمیل بزن',
    'Alert email address': 'نشانی ایمیل هشدار',
    'One email per check run, listing every product that changed. You are not emailed again until the price changes.':
        'در هر نوبت بررسی فقط یک ایمیل با فهرست همه محصولات تغییرکرده فرستاده می‌شود. تا قیمت دوباره عوض نشود ایمیل تکراری نمی‌گیرید.',
    'Pause between requests': 'مکث بین درخواست‌ها',
    'seconds': 'ثانیه',
    'A pause between pages keeps checks gentle on competitor sites and lowers the chance of being blocked.':
        'مکث بین صفحه‌ها فشار کمتری به سایت رقبا می‌آورد و احتمال مسدود شدن را کم می‌کند.',
    'Keep price history for': 'نگه‌داشتن تاریخچه قیمت به مدت',
    'days': 'روز',
    'The page answered with HTTP %d.': 'صفحه با کد HTTP %d پاسخ داد.',
    'The site may be blocking automatic checks.': 'ممکن است آن سایت بررسی خودکار را مسدود کرده باشد.',
    'No price found on the page. The site does not publish price data that can be read automatically.':
        'قیمتی در صفحه پیدا نشد. این سایت داده قیمتی که به‌صورت خودکار خوانده شود منتشر نمی‌کند.',
    '- %1$s: your price %2$s, %3$s sells it for %4$s (%5$s)': '- %1$s: قیمت شما %2$s، %3$s آن را %4$s می‌فروشد (%5$s)',
    'These products are now cheaper at a competitor:': 'این محصولات اکنون نزد یک رقیب ارزان‌ترند:',
    'Rival prices': 'قیمت رقبا',
    "Paste the link of this same product on competitor sites. The price is read from the page's product data (the same data Google uses), so most shops work without any setup.":
        'لینک همین محصول در سایت رقبا را اینجا بگذارید. قیمت از داده‌های محصولِ صفحه خوانده می‌شود (همان داده‌ای که گوگل استفاده می‌کند)، پس بیشتر فروشگاه‌ها بدون هیچ تنظیمی کار می‌کنند.',
    'Competitor product link': 'لینک محصول رقیب',
    'Name (optional)': 'نام (اختیاری)',
    'The competitor price is multiplied by this number. Use it when the site shows prices in another unit, for example 0.1 to turn Iranian rials into tomans.':
        'قیمت رقیب در این عدد ضرب می‌شود. وقتی آن سایت قیمت را با واحد دیگری نشان می‌دهد از آن استفاده کنید؛ مثلاً 0.1 برای تبدیل ریال به تومان.',
    'Price × ': 'قیمت × ',
    '+ Add competitor': '+ افزودن رقیب',
    'Latest prices': 'آخرین قیمت‌ها',
    'Save the product first if you changed the links.': 'اگر لینک‌ها را تغییر داده‌اید، اول محصول را به‌روزرسانی کنید.',
    'Price history': 'تاریخچه قیمت',
    'Twice a day': 'روزی دو بار',
    'Once a day': 'روزی یک بار',
    'Once a week': 'هفته‌ای یک بار',
    'Only when I click "Check now"': 'فقط وقتی «بررسی همین حالا» را بزنم',
    'Rival Price Watch needs WooCommerce to be installed and active.': 'افزونه ردیاب قیمت رقبا به ووکامرس نصب‌شده و فعال نیاز دارد.',
    'Prices by market': 'قیمت‌ها به تفکیک بازار',
    'Rivals are grouped by the currency they sell in and compared in that currency. Set your own price for each foreign market; without it, your shop price is converted with your exchange rates (≈).':
        'رقبا بر اساس واحد پولی که با آن می‌فروشند گروه‌بندی و در همان واحد پول مقایسه می‌شوند. برای هر بازار خارجی قیمت خودتان را وارد کنید؛ در غیر این صورت قیمت فروشگاه با نرخ تبدیل شما محاسبه می‌شود (≈).',
    'Your price:': 'قیمت شما:',
    'shop price': 'قیمت فروشگاه',
    'Your price in %s:': 'قیمت شما به %s:',
    '(empty: converted from your shop price)': '(خالی: از قیمت فروشگاه تبدیل شده)',
    '(set a price or an exchange rate to compare)': '(برای مقایسه، قیمت یا نرخ تبدیل وارد کنید)',
    'Market': 'بازار',
    'All markets (converted to shop currency)': 'همه بازارها (تبدیل به واحد پول فروشگاه)',
    # Currencies.
    'Currency': 'واحد پول',
    'Auto-detect': 'تشخیص خودکار',
    'Help: %s': 'راهنما: %s',
    'Which currency this site sells in. Auto-detect reads it from the page; if the page does not say, the link is not compared until you choose one here.':
        'این سایت با چه واحد پولی می‌فروشد. «تشخیص خودکار» آن را از صفحه می‌خواند؛ اگر صفحه چیزی نگوید، تا وقتی واحد پول را اینجا انتخاب نکنید این لینک مقایسه نمی‌شود.',
    'The competitor price is multiplied by this number before comparing, for example 1.1 if the site shows prices without a 10% tax. Leave it at 1 in most cases.':
        'قیمت رقیب پیش از مقایسه در این عدد ضرب می‌شود؛ مثلاً 1.1 اگر آن سایت قیمت را بدون ۱۰٪ مالیات نشان می‌دهد. در بیشتر موارد آن را 1 بگذارید.',
    'This site sells in %1$s. Add a %1$s to %2$s exchange rate in Settings to compare it.':
        'این سایت با %1$s می‌فروشد. برای مقایسه، نرخ تبدیل %1$s به %2$s را در تنظیمات وارد کنید.',
    'needs an exchange rate': 'نرخ تبدیل لازم است',
    'Exchange rates': 'نرخ تبدیل ارز',
    'Rival prices in another currency are converted to your shop currency (%s) before comparing. Fill in only the currencies your competitors use; leave the rest empty.':
        'قیمت رقبایی که با ارز دیگری می‌فروشند، پیش از مقایسه به واحد پول فروشگاه شما (%s) تبدیل می‌شود. فقط ارزهایی را که رقبایتان استفاده می‌کنند پر کنید و بقیه را خالی بگذارید.',
    'Rial and toman are converted automatically (1 toman = 10 rials).': 'ریال و تومان خودکار به هم تبدیل می‌شوند (هر تومان = ۱۰ ریال).',
    'Official rates downloaded on %s.': 'نرخ‌های رسمی در %s دریافت شد.',
    'Last saved on %s.': 'آخرین ذخیره: %s',
    "Fill in today's official rates": 'پر کردن با نرخ رسمی امروز',
    'From the free open.er-api.com service. Only sent when you click.': 'از سرویس رایگان open.er-api.com. فقط وقتی کلیک کنید درخواست فرستاده می‌شود.',
    'Your shop uses the rial or toman. Official rates are far from the free-market rate, so enter the market rate for each currency yourself.':
        'فروشگاه شما با ریال یا تومان کار می‌کند. نرخ رسمی با نرخ بازار آزاد فاصله زیادی دارد، پس نرخ بازار هر ارز را خودتان وارد کنید.',
    'Save exchange rates': 'ذخیره نرخ‌های تبدیل',
    'Exchange rates updated.': 'نرخ‌های تبدیل به‌روز شد.',
    'Exchange rates saved.': 'نرخ‌های تبدیل ذخیره شد.',
    'Could not download exchange rates.': 'دریافت نرخ‌های تبدیل ممکن نشد.',
    'The exchange-rate service returned no rates.': 'سرویس نرخ ارز هیچ نرخی برنگرداند.',
    'The exchange-rate service does not know your shop currency (%s). Enter rates by hand.':
        'سرویس نرخ ارز واحد پول فروشگاه شما (%s) را نمی‌شناسد. نرخ‌ها را دستی وارد کنید.',
    'Automatic rates are official rates, which are far from the free-market rate for the rial and toman. Enter your rates by hand.':
        'نرخ‌های خودکار نرخ رسمی هستند که برای ریال و تومان با نرخ بازار آزاد فاصله زیادی دارند. نرخ‌ها را دستی وارد کنید.',
    'US dollar': 'دلار آمریکا',
    'Euro': 'یورو',
    'British pound': 'پوند انگلیس',
    'Japanese yen': 'ین ژاپن',
    'Chinese yuan': 'یوان چین',
    'Swiss franc': 'فرانک سوئیس',
    'Canadian dollar': 'دلار کانادا',
    'Australian dollar': 'دلار استرالیا',
    'New Zealand dollar': 'دلار نیوزیلند',
    'Hong Kong dollar': 'دلار هنگ‌کنگ',
    'Singapore dollar': 'دلار سنگاپور',
    'South Korean won': 'وون کره جنوبی',
    'Indian rupee': 'روپیه هند',
    'Pakistani rupee': 'روپیه پاکستان',
    'Afghan afghani': 'افغانی افغانستان',
    'Iranian rial': 'ریال ایران',
    'Iranian toman': 'تومان ایران',
    'Iraqi dinar': 'دینار عراق',
    'UAE dirham': 'درهم امارات',
    'Saudi riyal': 'ریال عربستان',
    'Qatari riyal': 'ریال قطر',
    'Kuwaiti dinar': 'دینار کویت',
    'Bahraini dinar': 'دینار بحرین',
    'Omani rial': 'ریال عمان',
    'Turkish lira': 'لیر ترکیه',
    'Azerbaijani manat': 'منات آذربایجان',
    'Armenian dram': 'درام ارمنستان',
    'Georgian lari': 'لاری گرجستان',
    'Russian ruble': 'روبل روسیه',
    'Ukrainian hryvnia': 'گریونا اوکراین',
    'Israeli shekel': 'شکل اسرائیل',
    'Egyptian pound': 'پوند مصر',
    'Swedish krona': 'کرون سوئد',
    'Norwegian krone': 'کرون نروژ',
    'Danish krone': 'کرون دانمارک',
    'Polish zloty': 'زلوتی لهستان',
    'Czech koruna': 'کرون چک',
    'Hungarian forint': 'فورینت مجارستان',
    'Malaysian ringgit': 'رینگیت مالزی',
    'Thai baht': 'بات تایلند',
    'Indonesian rupiah': 'روپیه اندونزی',
    'Philippine peso': 'پزو فیلیپین',
    'Brazilian real': 'رئال برزیل',
    'Mexican peso': 'پزو مکزیک',
    'South African rand': 'راند آفریقای جنوبی',
    'None of the %2$d offers on the page matches "%1$s". Check the variant text for this link.':
        'هیچ\u200cکدام از %2$d پیشنهاد این صفحه با «%1$s» جور نیست. متن «مدل» این لینک را بررسی کنید.',
    'The alert email address in Settings is not valid.':
        'نشانی ایمیل هشدار در تنظیمات معتبر نیست.',
    'WordPress could not send the email.':
        'وردپرس نتوانست ایمیل را بفرستد.',
    'Only needed when the competitor page lists several versions of the product. Type the SKU or barcode of the right one, or words that describe it, for example: 256GB black. Leave empty to use the first product on the page.':
        'فقط وقتی لازم است که صفحه رقیب چند مدل از محصول را نشان می\u200cدهد. شناسه (SKU) یا بارکد مدل درست را بنویسید، یا چند کلمه که آن را مشخص کند، مثلاً: 256GB black. اگر خالی بماند، اولین محصول صفحه خوانده می\u200cشود.',
    'Variant (optional)':
        'مدل (اختیاری)',
    'Use "Test" to see what is read from a link before you save.':
        'پیش از ذخیره، با «آزمایش» ببینید از هر لینک چه چیزی خوانده می\u200cشود.',
    'Test':
        'آزمایش',
    'Reading the page…':
        'در حال خواندن صفحه…',
    'The test could not be run. Please try again.':
        'آزمایش انجام نشد. دوباره تلاش کنید.',
    'Paste a link first.':
        'اول یک لینک وارد کنید.',
    'This is not a link that can be checked.':
        'این لینک قابل بررسی نیست.',
    'Price: %s':
        'قیمت: %s',
    'In your currency: %s':
        'به واحد پول شما: %s',
    'not stated on the page':
        'در صفحه نوشته نشده',
    'in stock':
        'موجود',
    'Stock: %s':
        'موجودی: %s',
    'Product on the page: %s':
        'محصول در صفحه: %s',
    'Read from: %s':
        'خوانده\u200cشده از: %s',
    'This page lists %d offers or versions. The cheapest one in stock of the first product was used. Fill in "Variant" to pick the right one.':
        'این صفحه %d پیشنهاد یا مدل دارد. ارزان\u200cترین مدل موجودِ اولین محصول انتخاب شد. برای انتخاب مدل درست، خانه «مدل» را پر کنید.',
    'This page does not describe its versions in a way that can be read, so the variant text could not be checked.':
        'این صفحه مدل\u200cهایش را به شکلی که قابل خواندن باشد معرفی نکرده، پس متن «مدل» بررسی نشد.',
    'The last alert email could not be sent (%s). The alerts are kept and sending will be tried again.':
        'آخرین ایمیل هشدار فرستاده نشد (%s). هشدارها نگه داشته شده\u200cاند و دوباره برای ارسال تلاش می\u200cشود.',
    'variant not found':
        'مدل پیدا نشد',
    'currency unknown':
        'واحد پول نامشخص',
    'The page shows the price %s but does not say which currency it is in. Choose the currency for this link to compare it.':
        'صفحه قیمت %s را نشان می‌دهد اما نمی‌گوید به چه واحد پولی است. برای مقایسه، واحد پول این لینک را انتخاب کنید.',
    'Only when the competitor is cheaper by at least':
        'فقط وقتی رقیب دست\u200cکم این\u200cقدر ارزان\u200cتر است:',
    'The page shows a price that cannot be real, so it was not used.':
        'صفحه قیمتی نشان می\u200cدهد که نمی\u200cتواند واقعی باشد، پس استفاده نشد.',
    '"%1$s" is not a valid email address. Alerts still go to %2$s.':
        '«%1$s» نشانی ایمیل درستی نیست. هشدارها همچنان به %2$s فرستاده می\u200cشوند.',
    'Rival Price Watch: these competitor links were not added, because the address is not a valid public web address or its site could not be found right now. Check the address and save again:':
        'Rival Price Watch: این لینک‌های رقیب اضافه نشدند، چون نشانی وب عمومی معتبری نیستند یا سایتشان الان پیدا نشد. نشانی را بررسی کنید و دوباره ذخیره کنید:',
    'different currency':
        'ارز متفاوت',
    'The page sells in %1$s, but this link is set to %2$s, so the price is not compared. Choose %1$s (or Auto-detect) for this link, or use a page that sells in %2$s.':
        'این صفحه به %1$s می\u200cفروشد، اما ارز این لینک %2$s انتخاب شده است؛ برای همین قیمت مقایسه نمی\u200cشود. برای این لینک %1$s (یا تشخیص خودکار) را انتخاب کنید، یا صفحه\u200cای را بگذارید که به %2$s می\u200cفروشد.',
    'Match the variant by':
        'روش تطبیق نسخه',
    'Words in the name':
        'کلمه‌های نام محصول',
    'Exact SKU / barcode / MPN':
        'کد دقیق (SKU / بارکد / MPN)',
    'Only needed when the competitor page lists several versions of the product. Type words that describe the right one, for example: 256GB black (each word must appear as a whole word), or choose Exact SKU / barcode / MPN and type its code. Leave empty to use the first product on the page.':
        'فقط وقتی لازم است که صفحه رقیب چند نسخه از محصول دارد. کلمه‌هایی بنویسید که نسخه درست را مشخص می‌کنند، مثلاً: 256GB مشکی (هر کلمه باید به‌صورت یک کلمه کامل دیده شود)، یا «کد دقیق» را انتخاب کنید و کد آن را بنویسید. اگر خالی بماند، اولین محصول صفحه استفاده می‌شود.',
    'variant not confirmed':
        'مدل تأیید نشد',
    'settings changed, waiting for a new check':
        'تنظیمات تغییر کرد، در انتظار بررسی دوباره',
    'A price was found, but the page does not show that it belongs to "%s", so it is not compared. Clear the variant text if this page only sells one version.':
        'قیمتی پیدا شد، اما صفحه نشان نمی\u200cدهد که مربوط به «%s» است، پس مقایسه نمی\u200cشود. اگر این صفحه فقط یک مدل می\u200cفروشد، خانه «مدل» را خالی کنید.',
    'The link settings were changed. The price is read again at the next check.':
        'تنظیمات این لینک تغییر کرد. قیمت در بررسی بعدی دوباره خوانده می\u200cشود.',
    'Finding your products…':
        'در حال پیدا کردن محصولات شما…',
    'Checked %1$d of %2$d products. %3$d need attention.':
        '%1$d از %2$d محصول بررسی شد. %3$d مورد نیاز به رسیدگی دارد.',
    'Done. Loading the results…':
        'تمام شد. در حال بارگذاری نتیجه\u200cها…',
    'Stopped.':
        'متوقف شد.',
    'No published products to check.':
        'محصول منتشرشده\u200cای برای بررسی نیست.',
    'The check could not be run. Please try again.':
        'بررسی انجام نشد. لطفاً دوباره تلاش کنید.',
    'Self-check':
        'بررسی سایت خودم',
    'The page could not be read: %s. If this keeps happening, open Tools → Site Health: your server may not be able to reach its own address (the "loopback request" test).':
        'صفحه خوانده نشد: %s. اگر این مشکل تکرار شد، ابزارها ← سلامت سایت را باز کنید: شاید سرور شما نتواند به نشانی خودش وصل شود (آزمون «درخواست loopback»).',
    'The page answered with HTTP %d, so visitors and search engines may not see it either.':
        'صفحه با کد HTTP %d پاسخ داد، پس شاید بازدیدکنندگان و موتورهای جستجو هم آن را نبینند.',
    'No product data found on the page. Search engines and price-comparison sites cannot read the price. A maintenance or "coming soon" page, or a theme that removes WooCommerce\'s product data, can cause this.':
        'داده محصول در صفحه پیدا نشد. موتورهای جستجو و سایت\u200cهای مقایسه قیمت نمی\u200cتوانند قیمت را بخوانند. صفحه «در دست تعمیر» یا «به\u200cزودی»، یا قالبی که داده محصول ووکامرس را حذف می\u200cکند، می\u200cتواند علت این باشد.',
    'The page describes the product, but its product data has no price.':
        'صفحه محصول را معرفی می\u200cکند، اما داده محصول قیمت ندارد.',
    'The product data has a price but no currency (it should say %s).':
        'داده محصول قیمت دارد اما واحد پول ندارد (باید %s باشد).',
    'The product data says the currency is %1$s, but the page shows the price in %2$s. Sites that read the data may show a price 10 times too high or too low.':
        'در داده محصول واحد پول %1$s است، اما صفحه قیمت را به %2$s نشان می\u200cدهد. سایت\u200cهایی که این داده را می\u200cخوانند ممکن است قیمت را ۱۰ برابر بیشتر یا کمتر نشان دهند.',
    'none':
        'هیچ',
    'The product data says %1$s, but your shop sells in %2$s.':
        'در داده محصول %1$s آمده، اما فروشگاه شما به %2$s می\u200cفروشد.',
    'The product data says %1$s, but the price in WooCommerce is %2$s. A page cache or an SEO plugin may be showing an old price.':
        'در داده محصول %1$s آمده، اما قیمت در ووکامرس %2$s است. شاید کش صفحه یا افزونه سئو قیمت قدیمی را نشان می\u200cدهد.',
    'The page publishes this product more than once, with %d different prices. Often a theme or SEO plugin adds a second copy of the product data.':
        'صفحه این محصول را بیش از یک بار و با %d قیمت متفاوت منتشر می\u200cکند. معمولاً قالب یا افزونه سئو یک نسخه دوم از داده محصول اضافه می\u200cکند.',
    'The product data says "in stock", but the product is out of stock in WooCommerce.':
        'در داده محصول «موجود» آمده، اما محصول در ووکامرس ناموجود است.',
    'The product data says "out of stock", but the product is in stock in WooCommerce.':
        'در داده محصول «ناموجود» آمده، اما محصول در ووکامرس موجود است.',
    '%d block(s) of structured data on the page are not valid JSON, so most sites that read structured data will ignore them.':
        '%d بخش از داده ساختاریافته صفحه JSON معتبر نیست، پس بیشتر سایت\u200cهایی که داده ساختاریافته می\u200cخوانند آن را نادیده می\u200cگیرند.',
    'The price is only in meta tags or microdata. JSON-LD product data is read by more sites.':
        'قیمت فقط در تگ\u200cهای متا یا میکرودیتا است. داده محصول JSON-LD را سایت\u200cهای بیشتری می\u200cخوانند.',
    'The product data does not say whether the product is in stock.':
        'داده محصول نمی\u200cگوید محصول موجود است یا نه.',
    'The product data has no SKU, barcode (GTIN) or MPN. Price-comparison sites use these to match the same product across shops.':
        'داده محصول کد SKU، بارکد (GTIN) یا MPN ندارد. سایت\u200cهای مقایسه قیمت با این کدها همان محصول را در فروشگاه\u200cهای مختلف پیدا می\u200cکنند.',
    'Reads your own product pages the way search engines and price-comparison sites do, and lists product data that is missing or does not match your shop: price, currency, stock and product codes. Only pages of this site are read.':
        'صفحه\u200cهای محصول سایت خودتان را همان\u200cطور می\u200cخواند که موتورهای جستجو و سایت\u200cهای مقایسه قیمت می\u200cخوانند، و داده\u200cهایی را که جا افتاده یا با فروشگاه شما نمی\u200cخواند فهرست می\u200cکند: قیمت، واحد پول، موجودی و کد محصول. فقط صفحه\u200cهای همین سایت خوانده می\u200cشوند.',
    'Your store is in "Coming soon" mode. Visitors and search engines see the coming-soon page instead of your products, so the check will find no product data.':
        'فروشگاه شما در حالت «به\u200cزودی» است. بازدیدکنندگان و موتورهای جستجو به\u200cجای محصولات، صفحه «به\u200cزودی» را می\u200cبینند، پس بررسی هیچ داده محصولی پیدا نمی\u200cکند.',
    'Last full check: %s':
        'آخرین بررسی کامل: %s',
    'The last full check was stopped before the end.':
        'آخرین بررسی کامل پیش از پایان متوقف شد.',
    'Not checked yet.':
        'هنوز بررسی نشده.',
    'Check my product pages':
        'بررسی صفحه\u200cهای محصول من',
    'Stop':
        'توقف',
    'Needs attention (%d)':
        'نیاز به رسیدگی (%d)',
    'Problems (%d)':
        'مشکل\u200cها (%d)',
    'Warnings (%d)':
        'هشدارها (%d)',
    'All checked (%d)':
        'همه بررسی\u200cشده\u200cها (%d)',
    'Nothing to show here.':
        'چیزی برای نمایش نیست.',
    'Result':
        'نتیجه',
    'What was found':
        'آنچه پیدا شد',
    'View page':
        'دیدن صفحه',
    'Price, currency and stock in the product data match your shop.':
        'قیمت، واحد پول و موجودی در داده محصول با فروشگاه شما یکی است.',
    'Read: %1$s (from %2$s)':
        'خوانده\u200cشده: %1$s (از %2$s)',
    'Check again':
        'بررسی دوباره',
    'Problem':
        'مشکل',
    'Warning':
        'هشدار',
    'OK':
        'درست',
    'The page answered with HTTP %d. A firewall or security plugin on your site may be blocking automatic requests; if so, search engines may be blocked too. Check its settings or the page in a private browser window.':
        'صفحه با کد HTTP %d پاسخ داد. شاید دیوار آتش یا افزونه امنیتی سایت شما درخواست‌های خودکار را مسدود می‌کند؛ اگر چنین باشد، شاید موتورهای جستجو هم مسدود شوند. تنظیمات آن را بررسی کنید یا صفحه را در پنجره ناشناس مرورگر باز کنید.',
}
FA_PLURAL = {
    ('%d more is being checked in the background; refresh in a minute.', '%d more are being checked in the background; refresh in a minute.'):
        '%d لینک دیگر در پس‌زمینه بررسی می‌شود؛ یک دقیقه دیگر صفحه را تازه کنید.',
    ('Checked %d competitor link.', 'Checked %d competitor links.'): 'تعداد %d لینک رقیب بررسی شد.',
    ('Rival Price Watch: a competitor is cheaper on %d product', 'Rival Price Watch: competitors are cheaper on %d products'):
        'ردیاب قیمت رقبا: رقبا در %d محصول ارزان‌ترند',
}

HEADER_STRINGS = [
    'Rival Price Watch',
    'Track competitor prices for your WooCommerce products. Add competitor product links, get daily price checks, price history and email alerts when a rival is cheaper.',
]


def scan():
    q = r"'((?:[^'\\]|\\.)*)'"
    single = re.compile(r"\b(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\(\s*" + q + r"\s*,\s*'" + DOMAIN + "'")
    plural = re.compile(r"\b_n\(\s*" + q + r"\s*,\s*" + q + r"\s*,")
    s, p = list(HEADER_STRINGS), []
    for f in sorted(glob.glob(os.path.join(ROOT, '**', '*.php'), recursive=True)):
        if os.sep + 'languages' + os.sep in f or os.sep + 'tests' + os.sep in f:
            continue
        text = open(f, encoding='utf-8').read()
        for m in single.finditer(text):
            v = m.group(1).replace("\\'", "'")
            if v not in s:
                s.append(v)
        for m in plural.finditer(text):
            v = (m.group(1).replace("\\'", "'"), m.group(2).replace("\\'", "'"))
            if v not in p:
                p.append(v)
    return s, p


# A real printf placeholder such as %s, %d, %1$s or %%. A bare percent sign in prose
# ("a 10% tax") is not one, and flagging it makes msgfmt --check and Poedit warn.
FORMAT_SPEC = re.compile(r"%(?:\d+\$)?[-+ 0']*\d*(?:\.\d+)?[bcdeEfFgGosuxX%]")


def po_str(v):
    return '"' + v.replace('\\', '\\\\').replace('"', '\\"').replace('\n', '\\n') + '"'


def php_str(v):
    return "'" + v.replace('\\', '\\\\').replace("'", "\\'") + "'"


def write_po(path, s, p, tr, trp, lang):
    out = ['msgid ""', 'msgstr ""',
           '"Project-Id-Version: Rival Price Watch 0.4.0\\n"',
           '"MIME-Version: 1.0\\n"',
           '"Content-Type: text/plain; charset=UTF-8\\n"',
           '"Content-Transfer-Encoding: 8bit\\n"']
    if lang:
        out += ['"Language: %s\\n"' % lang, '"Plural-Forms: nplurals=1; plural=0;\\n"']
    else:
        out += ['"Plural-Forms: nplurals=INTEGER; plural=EXPRESSION;\\n"']
    out.append('"X-Domain: %s\\n"' % DOMAIN)
    out.append('')
    for v in s:
        if FORMAT_SPEC.search(v):
            out.append('#, php-format')
        out += ['msgid ' + po_str(v), 'msgstr ' + po_str(tr.get(v, '') if lang else ''), '']
    for a, b in p:
        out += ['#, php-format', 'msgid ' + po_str(a), 'msgid_plural ' + po_str(b)]
        if lang:
            out.append('msgstr[0] ' + po_str(trp.get((a, b), '')))
        else:
            out += ['msgstr[0] ""', 'msgstr[1] ""']
        out.append('')
    open(path, 'w', encoding='utf-8', newline='\n').write('\n'.join(out))


def write_mo(path, pairs):
    """pairs: list of (msgid bytes, msgstr bytes), header included with empty msgid."""
    pairs = sorted(pairs, key=lambda x: x[0])
    n = len(pairs)
    ids = b''
    strs = b''
    id_tab = []
    str_tab = []
    for k, v in pairs:
        id_tab.append((len(k), len(ids)))
        ids += k + b'\0'
        str_tab.append((len(v), len(strs)))
        strs += v + b'\0'
    start = 7 * 4
    ids_off = start + n * 16
    data_off = ids_off
    id_start = data_off
    str_start = id_start + len(ids)
    out = struct.pack('<7I', 0x950412de, 0, n, start, start + n * 8, 0, 0)
    for l, o in id_tab:
        out += struct.pack('<2I', l, id_start + o)
    for l, o in str_tab:
        out += struct.pack('<2I', l, str_start + o)
    out += ids + strs
    open(path, 'wb').write(out)


def write_compiled(lang, plural_forms, messages):
    """Write languages/<domain>-<lang>.mo and .l10n.php from msgid -> msgstr.

    A plural msgid is "singular\\0plural"; its msgstr is the forms joined by "\\0".
    """
    header = 'Content-Type: text/plain; charset=UTF-8\nLanguage: %s\nPlural-Forms: %s\n' % (lang, plural_forms)
    pairs = [(b'', header.encode())] + [(k.encode(), v.encode()) for k, v in messages.items()]
    write_mo(os.path.join(LANG, '%s-%s.mo' % (DOMAIN, lang)), pairs)

    lines = ['<?php', "return ['domain'=>'%s','plural-forms'=>%s,'language'=>'%s','messages'=>[" % (DOMAIN, php_str(plural_forms), lang)]
    for k, v in messages.items():
        lines.append('%s=>%s,' % (php_nul(k), php_nul(v)))
    lines.append(']];')
    open(os.path.join(LANG, '%s-%s.l10n.php' % (DOMAIN, lang)), 'w', encoding='utf-8', newline='\n').write('\n'.join(lines) + '\n')


def php_nul(v):
    """PHP string literal; a NUL (plural separator) is written as "\\0"."""
    return php_str(v).replace('\0', "'.\"\\0\".'") if '\0' in v else php_str(v)


def po_unquote(line):
    body = line.strip()[1:-1]
    out, i = [], 0
    while i < len(body):
        c = body[i]
        if c == '\\' and i + 1 < len(body):
            n = body[i + 1]
            out.append({'n': '\n', 't': '\t', '"': '"', '\\': '\\'}.get(n, n))
            i += 2
            continue
        out.append(c)
        i += 1
    return ''.join(out)


def read_po(path):
    """Read a .po file. Returns (header dict, {msgid: [msgstr forms]}).

    A plural entry is keyed "singular\\0plural". Fuzzy and empty entries are left out.
    """
    entries, header = {}, {}
    cur, field, fuzzy = {}, None, False

    def flush():
        if 'msgid' not in cur:
            return
        key = cur['msgid'] + ('\0' + cur['msgid_plural'] if 'msgid_plural' in cur else '')
        forms = [cur[k] for k in sorted((k for k in cur if k.startswith('msgstr')), key=lambda k: int(k[7:-1]) if '[' in k else 0)]
        if cur['msgid'] == '':
            for line in (forms[0] if forms else '').split('\n'):
                if ':' in line:
                    name, val = line.split(':', 1)
                    header[name.strip()] = val.strip()
        elif not fuzzy and forms and any(forms):
            entries[key] = forms

    for raw in open(path, encoding='utf-8').read().splitlines():
        line = raw.strip()
        if not line:
            flush()
            cur, field, fuzzy = {}, None, False
            continue
        if line.startswith('#'):
            if line.startswith('#,') and 'fuzzy' in line:
                fuzzy = True
            continue
        if line.startswith('"'):
            if field:
                cur[field] += po_unquote(line)
            continue
        m = re.match(r'(msgid_plural|msgid|msgstr\[\d+\]|msgstr|msgctxt)\s+(".*")$', line)
        if m:
            if m.group(1) == 'msgid' and 'msgid' in cur:
                flush()
                cur, fuzzy = {}, False
            field = m.group(1)
            cur[field] = po_unquote(m.group(2))
    flush()
    return header, entries


def main():
    os.makedirs(LANG, exist_ok=True)
    s, p = scan()
    missing = [v for v in s if v not in FA] + [str(v) for v in p if v not in FA_PLURAL]
    write_po(os.path.join(LANG, DOMAIN + '.pot'), s, p, {}, {}, None)
    write_po(os.path.join(LANG, DOMAIN + '-fa_IR.po'), s, p, FA, FA_PLURAL, 'fa_IR')

    messages = {}
    for v in s:
        if v in FA:
            messages[v] = FA[v]
    for a, b in p:
        if (a, b) in FA_PLURAL:
            messages[a + '\0' + b] = FA_PLURAL[(a, b)]
    write_compiled('fa_IR', 'nplurals=1; plural=0;', messages)
    print('strings:', len(s), 'plurals:', len(p), 'translated:', len(messages))
    if missing:
        print('MISSING TRANSLATIONS:')
        for m in missing:
            print('  ', m)

    # Every other language comes from its own .po file.
    for path in sorted(glob.glob(os.path.join(LANG, DOMAIN + '-*.po'))):
        lang = os.path.basename(path)[len(DOMAIN) + 1:-3]
        if lang == 'fa_IR':
            continue
        header, entries = read_po(path)
        plural_forms = header.get('Plural-Forms', '').strip().rstrip(';') + ';' if header.get('Plural-Forms') else 'nplurals=2; plural=(n != 1);'
        msgs, lost = {}, []
        for v in s:
            got = entries.get(v)
            if got and got[0]:
                msgs[v] = got[0]
            else:
                lost.append(v)
        for a, b in p:
            got = entries.get(a + '\0' + b)
            if got and all(got):
                msgs[a + '\0' + b] = '\0'.join(got)
            else:
                lost.append(a)
        write_compiled(lang, plural_forms, msgs)
        print('%s: translated %d of %d' % (lang, len(msgs), len(s) + len(p)))
        for m in lost:
            print('   untranslated:', m)


if __name__ == '__main__':
    main()
