Dark Media - Video Embed & Story Reading Timer Fix

এই আপডেটে:
1) Admin Post-এ Video URL না থাকলেও নিরাপদ সমর্থিত YouTube/Vimeo/Dailymotion iframe embed code থাকলে সেটি playable video হিসেবে ধরা হবে। Embed code থাকলে সেটি Video URL-এর ওপর অগ্রাধিকার পাবে।
2) Story unlock-এর পর নিচের ডান পাশে floating reading timer দেখাবে: পড়েছেন, বাকি সময়, progress percentage.
3) Timer কেবল পেজ visible এবং focused থাকলে বাড়বে। Timer পূর্ণ হলে আগের earn-claim.php endpoint দিয়ে একবার reward claim করবে।
4) Timer পূর্ণ হওয়ার আগে Back/refresh/tab close/navigation করলে browser confirmation দেখাবে যে চলে গেলে reward পাওয়া যাবে না।

Installation:
- আগে website এবং database backup নিন।
- Patch ZIP extract করে folder structure অক্ষত রেখে post.php, story.php এবং assets/style.css replace করুন।
- Database migration প্রয়োজন নেই।
- cPanel upload-এর পর browser cache clear করে পরীক্ষা করুন।

Notes:
- Embed code-এর iframe src অবশ্যই HTTPS/HTTP এবং supported provider domain (YouTube, YouTube-nocookie, youtu.be, Vimeo, Dailymotion) হতে হবে। arbitrary script/embed HTML নিরাপত্তার জন্য execute করা হয় না।
- Browser-এর beforeunload confirmation text browser নিজে নিয়ন্ত্রণ করে; custom text সব browser-এ দেখানো নাও হতে পারে।
- Client-side timer browser visible/focused state মাপে; কোনো client-side reward timer শতভাগ tamper-proof নয়। Server-side earn claim-এর বিদ্যমান session/token এবং duplicate-claim protections বহাল আছে।
