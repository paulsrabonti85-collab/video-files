DARK MEDIA — WATCH & READ TO EARN + WITHDRAWAL PATCH

এই আপডেটে যা যুক্ত হয়েছে:
1) Admin Post Add/Edit-এ Video URL এবং iframe Embed Code field.
2) Embed Code হিসেবে শুধু HTTP/HTTPS source-সহ একটি iframe গ্রহণ করা হয়; script/অন্যান্য HTML প্রত্যাখ্যান করা হয়।
3) Logged-in user video page-এ নির্ধারিত সময় ভিডিও দেখলে একবার points পাবে। HTML5 ভিডিওতে play state যাচাই হয়; iframe embed-এ cross-origin সীমাবদ্ধতার কারণে পেজ visible/focused থাকার সময় গণনা হয়।
4) Story unlock হওয়ার পর Admin নির্ধারিত সময় পেজ visible/focused থাকলে একবার story points পাবে।
5) User Account/Referral page-এ points balance, conversion rate, estimated taka value, withdrawal form ও history.
6) Admin > Referral & Points-এ video/story reward, watch/read duration, points-to-money conversion, minimum withdrawal এবং withdrawal request approve/reject/paid management.

DATABASE:
কোনো আলাদা SQL import লাগবে না। প্রয়োজনীয় dm_earn_claims, dm_user_withdrawals table এবং media.embed_code column প্রথম ব্যবহারে additive migration দিয়ে তৈরি হবে। Existing data/table drop করা হয় না।

UPLOAD:
প্রথমে website ও database backup নিন। Patch ZIP-এর ফাইলগুলো একই relative path-এ upload/replace করুন। Full ZIP ব্যবহার করলে hosting-এর বর্তমান uploads/ এবং config.php নিরাপদে preserve করুন; ZIP-এর config.php-তে থাকা credentials আপনার hosting অনুযায়ী যাচাই করুন।

IMPORTANT LIMITATIONS:
- Cross-origin YouTube/Vimeo iframe থেকে প্রকৃত playback state browser security-এর কারণে সরাসরি পড়া যায় না। iframe embed-এর reward timer তাই page visible/focused থাকার সময় ধরে; এটি শক্তিশালী anti-fraud playback verification নয়।
- Real payment স্বয়ংক্রিয় নয়। User request পাঠাবে; Admin bKash/Nagad/Rocket/Bank-এ manual payment করে Admin Panel-এ Mark Paid করবে।
- PHP syntax ও ZIP integrity পরীক্ষা করা হয়েছে; live cPanel database/browser/payment test করা হয়নি।
