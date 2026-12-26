<?php
// هشتم‌پلاس V4 - سرور واسط امن هوش مصنوعی
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error'=>'فقط درخواست POST مجاز است'], JSON_UNESCAPED_UNICODE); exit; }
$raw=file_get_contents('php://input'); $in=json_decode($raw,true);
if (!is_array($in)) { http_response_code(400); echo json_encode(['error'=>'درخواست نامعتبر است'],JSON_UNESCAPED_UNICODE); exit; }
$key=getenv('OPENAI_API_KEY');
if (!$key) { http_response_code(503); echo json_encode(['error'=>'کلید OPENAI_API_KEY در تنظیمات محیطی سرور ثبت نشده است'],JSON_UNESCAPED_UNICODE); exit; }
$tool=isset($in['tool'])?(string)$in['tool']:'tutor'; $subject=mb_substr((string)($in['subject']??'عمومی'),0,80);
$prompt=trim((string)($in['prompt']??'')); $source=trim((string)($in['source']??''));
if ($prompt==='') { http_response_code(400); echo json_encode(['error'=>'موضوع یا سؤال خالی است'],JSON_UNESCAPED_UNICODE); exit; }
if (mb_strlen($prompt)>8000 || mb_strlen($source)>20000) { http_response_code(413); echo json_encode(['error'=>'متن ورودی بیش از حد طولانی است'],JSON_UNESCAPED_UNICODE); exit; }
$count=max(3,min(30,(int)($in['count']??8)));
$names=['tutor'=>'دستیار آموزشی','quiz'=>'آزمون‌ساز','ppt'=>'پاورپوینت‌ساز','flashcards'=>'فلش‌کارت‌ساز','summary'=>'خلاصه‌ساز','mindmap'=>'ذهن‌نگاشت‌ساز','game'=>'بازی‌ساز آموزشی','step'=>'حل گام‌به‌گام'];
if (!isset($names[$tool])) { http_response_code(400); echo json_encode(['error'=>'ابزار ناشناخته است'],JSON_UNESCAPED_UNICODE); exit; }
$format='متن فارسی خوانا با تیترهای روشن برگردان.';
if ($tool==='ppt') $format="خروجی را به صورت JSON معتبر با کلید slides برگردان؛ slides آرایه‌ای از {$count} شیء با کلیدهای title, content, notes باشد. هر اسلاید آموزشی، مختصر و مناسب پایه هشتم باشد. هیچ متن بیرون JSON ننویس.";
elseif ($tool==='flashcards') $format="خروجی را به صورت JSON معتبر با کلید cards برگردان؛ cards آرایه‌ای از {$count} شیء با کلیدهای question و answer باشد. هیچ متن بیرون JSON ننویس.";
elseif ($tool==='quiz') $format="{$count} سؤال متنوع بساز و پاسخ‌نامه و توضیح کوتاه بده. سؤال‌های چهارگزینه‌ای گزینه‌ها و پاسخ صحیح داشته باشند. اگر منبع داده نشده، ادعا نکن که عین کتاب درسی است.";
elseif ($tool==='mindmap') $format='یک ذهن‌نگاشت متنی سلسله‌مراتبی با شاخه‌ها و زیرشاخه‌ها بساز.';
elseif ($tool==='step') $format='مسئله را مرحله‌به‌مرحله حل کن؛ در هر گام دلیل را ساده توضیح بده و در پایان پاسخ را بررسی کن.';
elseif ($tool==='game') $format="یک بازی آموزشی قابل اجرا با {$count} پرسش، گزینه‌ها، پاسخ درست و بازخورد بساز.";
elseif ($tool==='summary') $format='خلاصه‌ای دقیق، نکات کلیدی، واژه‌های مهم و چند پرسش مرور ارائه کن.';
$system='تو آموزگار دقیق و ایمن پایه هشتم هستی. فقط به فارسی پاسخ بده، متناسب با سطح دانش‌آموز کلاس هشتم. اگر منبع کاربر مبناست، به آن وفادار بمان و اطلاعات نامطمئن را مشخص کن. اطلاعات شخصی نخواه. از محتوای نامناسب برای نوجوانان پرهیز کن. ابزار درخواستی: '.$names[$tool].'. '.$format;
$user="درس: {$subject}\nموضوع/درخواست: {$prompt}\nمتن منبع (اگر موجود است):\n{$source}";
$payload=['model'=>getenv('OPENAI_MODEL')?:'gpt-4o-mini','messages'=>[['role'=>'system','content'=>$system],['role'=>'user','content'=>$user]],'temperature'=>0.5];
$ch=curl_init('https://api.openai.com/v1/chat/completions'); curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$key],CURLOPT_POSTFIELDS=>json_encode($payload,JSON_UNESCAPED_UNICODE),CURLOPT_TIMEOUT=>90]);
$res=curl_exec($ch); $err=curl_error($ch); $status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
if ($res===false) { http_response_code(502); echo json_encode(['error'=>'اتصال به سرویس هوش مصنوعی ناموفق بود: '.$err],JSON_UNESCAPED_UNICODE); exit; }
$data=json_decode($res,true); if ($status<200 || $status>=300) { http_response_code(502); echo json_encode(['error'=>$data['error']['message']??'خطا از سرویس هوش مصنوعی'],JSON_UNESCAPED_UNICODE); exit; }
$text=$data['choices'][0]['message']['content']??'';
if ($tool==='ppt' || $tool==='flashcards') { $clean=preg_replace('/^```(?:json)?\s*|\s*```$/u','',trim($text)); $obj=json_decode($clean,true); if (is_array($obj)) { echo json_encode(['text'=>$text]+$obj,JSON_UNESCAPED_UNICODE); exit; } }
echo json_encode(['text'=>$text],JSON_UNESCAPED_UNICODE);
