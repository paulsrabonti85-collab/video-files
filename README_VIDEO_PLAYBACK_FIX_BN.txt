Dark Media – Video Playback Fix

এই আপডেটে post.php-এর Play button click handling আরও নির্ভরযোগ্য করা হয়েছে এবং poster image-এর hidden state CSS দিয়ে জোরপূর্বক কার্যকর করা হয়েছে। Play button-এর pulse animation এবং mobile touch interaction বজায় রাখা হয়েছে।

সমর্থিত লিংক:
- YouTube watch / youtu.be / shorts / live / embed
- Vimeo
- Dailymotion
- সরাসরি MP4 / WebM / OGV / OGG ফাইল URL
- অন্যান্য HTTP/HTTPS URL iframe-এ খোলার চেষ্টা করা হবে; তবে সংশ্লিষ্ট সাইট embedding অনুমোদন না করলে ভিডিও চলবে না।

আপলোড:
1. আগে বর্তমান ওয়েবসাইটের backup নিন।
2. ZIP extract করে একই folder structure রেখে ফাইলগুলো overwrite করুন।
3. এই playback fix-এর জন্য আলাদা SQL query প্রয়োজন নেই।
4. Browser cache clear করে post page reload করুন।

যদি কোনো নির্দিষ্ট YouTube ছাড়া অন্য সাইটের ভিডিও না চলে, সেই exact video URL দিয়ে পরীক্ষা করতে হবে। সব সাইটের সাধারণ webpage URL সরাসরি playable video stream নয়।
