<?php
// user/couple_cosmic.php

// =================================================================
// [FUNCTION 1] အင်္ဂလိပ် မွေးသက္ကရာဇ်ကနေ မြန်မာသက္ကရာဇ် တွက်ချက်ခြင်း
// =================================================================
function getMyanmarYear($dob_string) {
    if (empty($dob_string) || $dob_string === '0000-00-00') {
        return date('Y') - 638;
    }
    $timestamp = strtotime($dob_string);
    $eng_year = intval(date('Y', $timestamp));
    $eng_month = intval(date('m', $timestamp));
    $eng_day = intval(date('d', $timestamp));

    if ($eng_month < 4 || ($eng_month == 4 && $eng_day < 17)) {
        $myanmar_year = $eng_year - 639;
    } else {
        $myanmar_year = $eng_year - 638;
    }
    return $myanmar_year;
}

// =================================================================
// [FUNCTION 2] မြန်မာခုနှစ်ကို ၃ နဲ့စားပြီး နက္ခတ်ခွဲခြားခြင်း
// =================================================================
function getNakkhhat($myanmar_year) {
    $remainder = $myanmar_year % 3;
    if ($remainder == 1) {
        return ['type' => 'နတ်နက္ခတ်', 'icon' => 'fa-gopuram', 'color' => '#3498db'];
    } elseif ($remainder == 2) {
        return ['type' => 'လူနက္ခတ်', 'icon' => 'fa-user-astronaut', 'color' => '#2ecc71'];
    } else {
        return ['type' => 'ဘီလူးနက္ခတ်', 'icon' => 'fa-spaghetti-monster-flying', 'color' => '#e74c3c'];
    }
}

// =================================================================
// [FUNCTION 3] နက္ခတ်နှစ်ခု တိုက်စစ်ပြီး ဟောကိန်းထုတ်ခြင်း
// =================================================================
function getCosmicPrediction($nak1, $nak2) {
    $pair = [$nak1, $nak2];
    sort($pair);
    $match_key = $pair[0] . '-' . $pair[1];

    switch ($match_key) {
        case 'လူနက္ခတ်-လူနက္ခတ်':
            return "နှစ်ယောက်လုံးက လူနက္ခတ်ချင်း တူညီကြတဲ့အတွက် တစ်ယောက်နဲ့တစ်ယောက်ကြားမှာ ချစ်ခြင်းမေတ္တာတွေ မျှမျှတတရှိပြီး အပြန်အလှန် နားလည်မှုအပြည့်နဲ့ အမြဲချစ်ခင်ရလိမ့်မယ်။";
        case 'လူနက္ခတ်-နတ်နက္ခတ်':
            return "လူနဲ့နတ် ပေါင်းဖက်ရသလိုမျိုး အလွန် ထူးခြားပြီး မွန်မြတ်လှပါတယ်။ ဘဝမှာ ရွှေငွေရတနာ လွန်စွာချမ်းသာကြွယ်ဝပြီး စိတ်ဆင်းရဲမှုမရှိဘဲ အေးချမ်းစွာ နေထိုင်ရလိမ့်မယ်။";
        case 'ဘီလူးနက္ခတ်-လူနက္ခတ်':
            return "ဘီလူးနဲ့ လူ တွေ့ဆုံခြင်းဖြစ်လို့ စရိုက်ချင်းမတူဘဲ စိတ်သဘောထား ကွဲလွဲတတ်ပါတယ်။ အတူမနေရဘဲ အကြောင်းအမျိုးမျိုးကြောင့် ကွဲကွာတတ်လို့ သတိထား ညှိနှိုင်းရပါမယ်။";
        case 'ဘီလူးနက္ခတ်-နတ်နက္ခတ်':
            return "ဘီလူးနဲ့ နတ် ထိမ်းမြားခြင်းသည် မမျှော်လင့်ထားတဲ့ ကောင်းကျိုးအနန္တကို ပေးစွမ်းနိုင်ပါတယ်။ ဘဝမှာ အောင်မြင်မှု အဆင့်ဆင့်ရရှိပြီး ကြုံတွေ့လာရမယ့် ရန်အမျိုးမျိုးကို အောင်နိုင်လိမ့်မယ်။";
        case 'နတ်နက္ခတ်-နတ်နက္ခတ်':
            return "နတ်ချင်းချင်း ထိမ်းမြားပေါင်းဖက်ရသလို အင်မတန် အန္တရာယ်ကင်းတဲ့ စုံတွဲပါ။ ရောဂါဘယ ကင်းဝေးပြီး တစ်ယောက်ကိုတစ်ယောက် လက်တွဲ စောင့်ရှောက်ရင်း အသက်ရာကျော် ရှည်ရှည်နေရတတ်သည်။";
        case 'ဘီလူးနက္ခတ်-ဘီလူးနက္ခတ်':
            return "ဘီလူးချင်းချင်း ထိမ်းမြားခြင်းဟာ အာဏာနဲ့ စွမ်းအားကို ပိုင်ဆိုင်စေပါတယ်။ လူမှုပတ်ဝန်းကျင်မှာ ဩဇာတိက္ကမ ကြီးမားပြီး ကောင်းသတင်းတွေ အရပ်ရပ် ကျော်ဇောထင်ရှားတတ်သည်။";
        default:
            return "ကြယ်တာရာများက သင်တို့နှစ်ဦးကို ကောင်းမွန်စွာ လမ်းညွှန်နေပါတယ်။";
    }
}

// =================================================================
// [FUNCTION 4] birth_day_name ကလာတဲ့စာသားကို မြန်မာနေ့နံအဖြစ် သတ်မှတ်ခြင်း
// =================================================================
function getMyanmarDayName($day_string) {
    $day = strtolower(trim($day_string));
    if (strpos($day, 'sun') !== false || strpos($day, 'တနင်္ဂနွေ') !== false) return 'တနင်္ဂနွေ';
    if (strpos($day, 'mon') !== false || strpos($day, 'တနင်္လာ') !== false) return 'တနင်္လာ';
    if (strpos($day, 'tue') !== false || strpos($day, 'အင်္ဂါ') !== false) return 'အင်္ဂါ';
    if (strpos($day, 'wed') !== false || strpos($day, 'ဗုဒ္ဓဟူး') !== false) return 'ဗုဒ္ဓဟူး';
    if (strpos($day, 'thu') !== false || strpos($day, 'ကြာသပတေး') !== false) return 'ကြာသပတေး';
    if (strpos($day, 'fri') !== false || strpos($day, 'သောကြာ') !== false) return 'သောကြာ';
    if (strpos($day, 'sat') !== false || strpos($day, 'စနေ') !== false) return 'စနေ';
    if (strpos($day, 'rahu') !== false || strpos($day, 'ရာဟု') !== false) return 'ရာဟု';
    return 'တနင်္ဂနွေ';
}

// =================================================================
// [FUNCTION 5] နေ့နံအလိုက် တွက်ချက်မှု (စာအုပ်ပါ ဟောကိန်း + Motivation အကြံပြုချက်)
// =================================================================
function getDayMatchPrediction($day1, $day2, $my_gender, $partner_gender) {
    $my_g = strtoupper(trim($my_gender));
    $partner_g = strtoupper(trim($partner_gender));

    $male_day = '';
    $female_day = '';

    if ($my_g === 'MALE' || $partner_g === 'FEMALE') {
        $male_day = $day1; $female_day = $day2;
    } elseif ($my_g === 'FEMALE' || $partner_g === 'MALE') {
        $male_day = $day2; $female_day = $day1;
    }

    // --- ကျား/မ သီးသန့် ဟောကိန်းများ (၂၅ မှ ၂၈) ---
    if ($male_day === 'စနေ' && $female_day === 'တနင်္ဂနွေ') {
        return [
            'status' => 'အကျိုးပေး (ဘဝစိုပြည်)', 'color' => '#2ecc71', 'bg' => '#ebf9f0', 'is_bad' => false,
            'desc' => "ယောက်ျား စနေ၊ မိန်းမ တနင်္ဂနွေ ဆိုပါလျှင် ဘဝအခြေအနေ စိုပြည်တင့်တယ် အဆင်ပြေပါလိမ့်မည်။"
        ];
    }
    if ($male_day === 'ဗုဒ္ဓဟူး' && $female_day === 'တနင်္ဂနွေ') {
        return [
            'status' => 'သတိပြုရန် (ချမ်းသာမှုနည်း)', 'color' => '#e67e22', 'bg' => '#fdf6f0', 'is_bad' => true,
            'desc' => "ယောက်ျား ဗုဒ္ဓဟူး၊ မိန်းမ တနင်္ဂနွေ ဆိုပါလျှင် စိတ်ချမ်းသာမှု နည်းပါးလိမ့်မည်။"
        ];
    }
    if ($male_day === 'တနင်္ဂနွေ' && $female_day === 'ကြာသပတေး') {
        return [
            'status' => 'အထူးကောင်း (စိုပြည်သာယာ)', 'color' => '#1abc9c', 'bg' => '#e8f8f5', 'is_bad' => false,
            'desc' => "ယောက်ျား တနင်္ဂနွေ၊ မိန်းမ ကြာသပတေး ဆိုပါလျှင် အိမ်ထောင်ရေး စိုပြည်သာယာပါလိမ့်မည်။"
        ];
    }
    if ($male_day === 'အင်္ဂါ' && $female_day === 'စနေ') {
        return [
            'status' => 'အထူးကောင်း (စီးပွားတိုးတက်)', 'color' => '#2ecc71', 'bg' => '#ebf9f0', 'is_bad' => false,
            'desc' => "ယောက်ျား အင်္ဂါ၊ မိန်းမ စနေ ဆိုပါလျှင် စီးပွားဥစ္စာ အလွန်တိုးတက်ဖြစ်ထွန်းပါလိမ့်မည်။"
        ];
    }

    $pair = [$day1, $day2];
    sort($pair);
    $match_key = $pair[0] . '-' . $pair[1];

    switch ($match_key) {
        // --- နေ့နံတူအတွဲများ (၁ မှ ၇) ---
        case 'တနင်္ဂနွေ-တနင်္ဂနွေ':
            return [
                'status' => 'နေ့နံတူ (မေတ္တာခရီး)', 'color' => '#e91e63', 'bg' => '#fdf2f5', 'is_bad' => false,
                'desc' => "သင်တို့နှစ်ဦးလုံး တနင်္ဂနွေနေ့နံချင်း တူညီကြတဲ့အတွက် ထိုသူနှစ်ဦး၏ အိမ်ထောင်ရေး မေတ္တာခရီးလမ်းသည် လေးနက်ခိုင်မြဲပါလိမ့်မည်။"
            ];
        case 'တနင်္လာ-တနင်္လာ':
            return [
                'status' => 'နေ့နံတူ (စီးပွားဖြစ်)', 'color' => '#2ecc71', 'bg' => '#ebf9f0', 'is_bad' => false,
                'desc' => "သင်တို့နှစ်ဦးလုံး တနင်္လာနေ့နံချင်း တူညီကြတဲ့အတွက် ထိုသူနှစ်ဦးအဖို့ စီးပွားရေး ဖြစ်ထွန်းအောင်မြင်တတ်ပါသည်။"
            ];
        case 'အင်္ဂါ-အင်္ဂါ':
            return [
                'status' => 'နေ့နံတူ (သတိပြုရန်)', 'color' => '#e74c3c', 'bg' => '#fdf2f2', 'is_bad' => true,
                'desc' => "သင်တို့နှစ်ဦးလုံး အင်္ဂါနေ့နံချင်း တူညီကြတဲ့အတွက် အမျိုးသားသည် ဦးစွာ မရဏဘဝသို့ ရောက်ရှိတတ်သဖြင့် တစ်ယောက်ကိုတစ်ယောက် ပိုမိုဂရုစိုက်ပေးရန် လိုအပ်ပါသည်။"
            ];
        case 'ဗုဒ္ဓဟူး-ဗုဒ္ဓဟူး':
            return [
                'status' => 'နေ့နံတူ (သောကကင်းဝေး)', 'color' => '#9b59b6', 'bg' => '#f8f1fb', 'is_bad' => false,
                'desc' => "သင်တို့နှစ်ဦးလုံး ဗုဒ္ဓဟူးနေ့နံချင်း တူညီကြတဲ့အတွက် စိတ်သောကတို့ ရောက်ရော့နိုင်ခဲပါလိမ့်မည်။ သောကငြိမ်းအေးနေနိုင်ရေးကို ကြံစည်တွေးတော လုပ်ဆောင်ပါလေလော့။"
            ];
        case 'ကြာသပတေး-ကြာသပတေး':
            return [
                'status' => 'နေ့နံတူ (ချမ်းသာသုခ)', 'color' => '#f1c40f', 'bg' => '#fefefa', 'is_bad' => false,
                'desc' => "သင်တို့နှစ်ဦးလုံး ကြာသပတေးနေ့နံချင်း တူညီကြတဲ့အတွက် တူနှစ်ကိုယ်ပေါင်းဖက်သည့် သမယဝယ် ချမ်းသာသုခနှင့် ပြည့်စုံပါလိမ့်မည်။"
            ];
        case 'သောကြာ-သောကြာ':
            return [
                'status' => 'နေ့နံတူ (ရွှေငွေရတနာ)', 'color' => '#1abc9c', 'bg' => '#e8f8f5', 'is_bad' => false,
                'desc' => "သင်တို့နှစ်ဦးလုံး သောကြာနေ့နံချင်း တူညီကြတဲ့အတွက် ရွှေတွဲလဲ ငွေတွဲလဲ၊ အိမ်ကောင်းအိမ်မြတ် သားကောင်းသမီးကောင်းများ ပိုင်ဆိုင်လျက် ချမ်းတောင့်ချမ်းသာစွာ နေရတတ်ပါသည်။"
            ];
        case 'စနေ-စနေ':
            return [
                'status' => 'နေ့နံတူ (သတိပြုရန်)', 'color' => '#7f8c8d', 'bg' => '#f4f6f6', 'is_bad' => true,
                'desc' => "သင်တို့နှစ်ဦးလုံး စနေနေ့နံချင်း တူညီကြတဲ့အတွက် သေလွယ်ပျောက်လွယ် ဖြစ်တတ်သဖြင့် အိမ်ထောင်ရေးတွင် အပြန်အလှန် ပိုမိုနားလည်မှုရှိရှိ ထိန်းသိမ်းရပါမည်။"
            ];

        // --- ပုံပါအတွဲများ (၈ မှ ၂၄) ---
        case 'တနင်္ဂနွေ-စနေ':
            return [
                'status' => 'အတိုက်အခံ (အလယ်အလတ်)', 'color' => '#e67e22', 'bg' => '#fdf6f0', 'is_bad' => true,
                'desc' => "စနေနှင့် တနင်္ဂနွေတို့ ယူမိကြလျှင် မတည့်အတူနေဆိုသကဲ့သို့ ဖြစ်မည်။ စီးပွားလည်း တက်သင့်သလောက်မတက်ဘဲ လူလတ်တန်းစားအဆင့်မျိုးသာ ရှိနေပါလိမ့်မည်။"
            ];
        case 'တနင်္လာ-အင်္ဂါ':
            return [
                'status' => 'သဘောကွဲလွဲ (သတိပြုရန်)', 'color' => '#d35400', 'bg' => '#fdf5f0', 'is_bad' => true,
                'desc' => "တနင်္လာနှင့် အင်္ဂါတို့ ယူမိကြလျှင် သဘောထားချင်း အမြဲလိုလို ကွဲလွဲနေတတ်သည်။ နောက်ဆုံး ကွာရှင်းပြတ်စဲသည့် အခြေအနေသို့ပင် ရောက်ရှိတတ်သဖြင့် အထူးသတိပြု သည်းခံရပါမည်။"
            ];
        case 'အင်္ဂါ-ဗုဒ္ဓဟူး':
            return [
                'status' => 'သတိပြုရန် (ဆင်းရဲဒုက္ခ)', 'color' => '#e74c3c', 'bg' => '#fdf2f2', 'is_bad' => true,
                'desc' => "အင်္ဂါနှင့် ဗုဒ္ဓဟူးတို့ ယူမိကြလျှင် ဆေးဖိုးဝါးခများ ကုန်ကျမည်။ စားဝတ်နေရေးမှာလည်း นိမ့်ကျပြီး ဆင်းရဲကောင်းဆင်းရဲတတ်ပါသည်။"
            ];
        case 'ဗုဒ္ဓဟူး-ကြာသပတေး':
            return [
                'status' => 'သင့်မြတ် (အဆင်ပြေ)', 'color' => '#f39c12', 'bg' => '#fef9f0', 'is_bad' => false,
                'desc' => "ကြာသပတေးနှင့် ဗုဒ္ဓဟူးတို့ ယူမိကြလျှင် စားဝတ်နေရေး အတော်အတန် အဆင်ပြေပါလိမ့်မည်။"
            ];
        case 'ကြာသပတေး-သောကြာ':
            return [
                'status' => 'သောကများ (သတိပြုရန်)', 'color' => '#e67e22', 'bg' => '#fdf6f0', 'is_bad' => true,
                'desc' => "ကြာသပတေးနှင့် သောကြာတို့ ယူမိကြလျှင် သောကဗျာပါဒတို့ များနေပါလိမ့်မည်။"
            ];
        case 'သောကြာ-စနေ':
            return [
                'status' => 'စကားများ (စိတ်ညစ်ရတတ်)', 'color' => '#d35400', 'bg' => '#fdf5f0', 'is_bad' => true,
                'desc' => "သောကြာနှင့် စနေတို့ ယူမိကြလျှင် ထစ်ခနဲဆို စကားများမည်၊ ရန်ဖြစ်မည်။ အိမ်ထောင်သက် ကြာလေလေ စိတ်ညစ်ရလေလေ ဖြစ်တတ်ပါသည်။"
            ];
        case 'တနင်္လာ-စနေ':
            return [
                'status' => 'သင့်မြတ် (ဘဝကောင်း)', 'color' => '#3498db', 'bg' => '#eef7fc', 'is_bad' => false,
                'desc' => "တနင်္လာနှင့် စနေတို့ ယူမိကြလျှင် ရှာဖွေရရှိပြီး ဘဝအခြေအနေ ကောင်းပါလိမ့်မည်။ သို့ရာတွင် တစ်ယောက်နှင့်တစ်ယောက် ကတောက်ကဆ ရှိနေလိမ့်မည်။"
            ];
        case 'တနင်္လာ-ကြာသပတေး':
            return [
                'status' => 'အထူးကောင်း (ချမ်းသာသုခ)', 'color' => '#2ecc71', 'bg' => '#ebf9f0', 'is_bad' => false,
                'desc' => "တနင်္လာနှင့် ကြာသပတေးတို့ ယူမိကြလျှင် ချမ်းတောင့်ချမ်းသာ နေကြရပါမည်။ သို့ရာတွင် အမြဲတစေ သင့်မြတ်ခြင်းမျိုးတော့ မရှိပါ။"
            ];
        case 'ตနင်္လာ-သောကြာ':
            return [
                'status' => 'အကျိုးပေး (စီးပွားတက်)', 'color' => '#1abc9c', 'bg' => '#e8f8f5', 'is_bad' => false,
                'desc' => "တနင်္လာနှင့် သောကြာတို့ ယူမိကြလျှင် စိတ်ဖက်မဟုတ်သော်လည်း ရေရှည်မှာမူ စီးပွားရေး တိုးတက်ဖွံ့ဖွိုးတတ်ပါသည်။"
            ];
        case 'အင်္ဂါ-ကြာသပတေး':
            return [
                'status' => 'အထူးကောင်း (ချမ်းသာသုခ)', 'color' => '#2ecc71', 'bg' => '#ebf9f0', 'is_bad' => false,
                'desc' => "ကြာသပတေးနှင့် အင်္ဂါတို့ ယူမိကြလျှင် ချမ်းတောင့်ချမ်းသာ နေရမည်။ ရိုးမြေကျ ပေါင်းသင်းသွားရပါမည်။"
            ];
        case 'အင်္ဂါ-သောကြာ':
            return [
                'status' => 'အထူးကောင်း (ချစ်ခြင်းမေတ္တာ)', 'color' => '#e91e63', 'bg' => '#fdf2f5', 'is_bad' => false,
                'desc' => "အင်္ဂါနှင့် သောကြာတို့ ယူမိကြလျှင် ချမ်းသာသုခနှင့် ပြည့်စုံမည်။ ၎င်းတို့၏ ချစ်ခြင်းသည် အပေါင်းအသင်း မေတ္တာမျိုး ဖြစ်ပါသည်။"
            ];
        case 'အင်္ဂါ-စနေ':
            return [
                'status' => 'အလယ်အလတ် (နောက်မှကောင်း)', 'color' => '#f39c12', 'bg' => '#fef9f0', 'is_bad' => false,
                'desc' => "အင်္ဂါနှင့် စနေတို့ ယူမိကြလျှင် အစပိုင်း၌ ပဋိပက္ခကလေးတွေ ရှိနေတတ်သည်။ နောက်မှ ပြေလည်မှုရရှိလာပြီး အစစအရာရာ တိုးတက်ကောင်းမွန်လာလိမ့်မည်။"
            ];
        case 'တနင်္ဂနွေ-အင်္ဂါ':
            return [
                'status' => 'သတိပြုရန် (အတိုက်အခံ)', 'color' => '#e74c3c', 'bg' => '#fdf2f2', 'is_bad' => true,
                'desc' => "တနင်္ဂနွေနှင့် အင်္ဂါတို့ ယူမိကြလျှင် အကျိုးပေးဆိုးပါသည်။ တစ်ယောက်နှင့်တစ်ယောက် ညှိ၍မရသကဲ့သို့ စီးပွားလည်း မဖြစ်တတ်ပါ။"
            ];
        case 'အင်္ဂါ-ရာဟု':
            return [
                'status' => 'သတိပြုရန် (ဆင်းရဲတွင်း)', 'color' => '#e74c3c', 'bg' => '#fdf2f2', 'is_bad' => true,
                'desc' => "စိတ်ဆင်းရဲရမည့် အိမ်ထောင်ရေးဖြစ်ပြီး ဆင်းရဲတွင်း သံသရာ၌ လည်၍နေပါလိမ့်မည်။"
            ];
        case 'ကြာသပတေး-စနေ':
            return [
                'status' => 'သင့်မြတ် (လွမ်းခြုံမှုရှိ)', 'color' => '#f39c12', 'bg' => '#fef9f0', 'is_bad' => false,
                'desc' => "ကြာသပတေးနှင့် စနေတို့ ယူမိကြလျှင် စိတ်ချမ်းသာစရာများ လွှမ်းခြုံ၍ နေပါလိမ့်မည်။"
            ];
        case 'ဗုဒ္ဓဟူး-စနေ':
            return [
                'status' => 'အထူးကောင်း (ချမ်းသာသုခ)', 'color' => '#2ecc71', 'bg' => '#ebf9f0', 'is_bad' => false,
                'desc' => "စနေနှင့် ဗုဒ္ဓဟူးတို့ ယူမိကြလျှင် အတိုင်းထက်အလွန် တံခွန်နှင့် ကုက္ကားဆိုသကဲ့သို့ လိုက်ဖက်ပြီး ချမ်းသာသုခနှင့် ပြည့်စုံပါလိမ့်မည်။"
            ];
        case 'ဗုဒ္ဓဟူး-သောကြာ':
            return [
                'status' => 'သတိပြုရန် (ကိုယ်စိတ်ဆင်းရဲ)', 'color' => '#e74c3c', 'bg' => '#fdf2f2', 'is_bad' => true,
                'desc' => "သောကြာနှင့် ဗုဒ္ဓဟူးတို့ ယူမိကြလျှင် စိတ်ဆင်းရဲ၊ ကိုယ်ဆင်းရဲ ဖြစ်တတ်ပါသည်။"
            ];
    }

    return [
        'status' => 'သင့်မြတ်သောဖက်', 'color' => '#f39c12', 'bg' => '#fef9f0', 'is_bad' => false,
        'desc' => "သင်တို့နှစ်ဦးရဲ့ နေ့နံဟာ အလယ်အလတ် သင့်မြတ်တဲ့အတွဲ ဖြစ်ပါတယ်။ တစ်ယောက်ရဲ့ လိုအပ်ချက်ကို တစ်ယောက်က နားလည်ပေးခြင်းဖြင့် တည်ငြိမ်တဲ့ အချစ်ခရီးလမ်းကို တည်ဆောက်သွားနိုင်ပါတယ်။"
    ];
}

// =================================================================
// 6. Database မှ အချက်အလက်များ ဆွဲထုတ်ခြင်း
// =================================================================
$my_dob = ""; $partner_dob = "";
$my_day_raw = ""; $partner_day_raw = "";
$my_gender = ""; $partner_gender = "";

$stmt = $conn->prepare("SELECT birth_date, birth_day_name, gender FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
if ($res = $stmt->get_result()->fetch_assoc()) {
    $my_dob = $res['birth_date'] ?? "";
    $my_day_raw = $res['birth_day_name'] ?? "";
    $my_gender = $res['gender'] ?? "";
}
$stmt->close();

if ($partner_id > 0) {
    $stmt2 = $conn->prepare("SELECT birth_date, birth_day_name, gender FROM users WHERE id = ?");
    $stmt2->bind_param("i", $partner_id);
    $stmt2->execute();
    if ($res2 = $stmt2->get_result()->fetch_assoc()) {
        $partner_dob = $res2['birth_date'] ?? "";
        $partner_day_raw = $res2['birth_day_name'] ?? "";
        $partner_gender = $res2['gender'] ?? "";
    }
    $stmt2->close();
}

// =================================================================
// 7. တွက်ချက်မှုအပိုင်း လုပ်ဆောင်ခြင်း
// =================================================================
$my_m_year = getMyanmarYear($my_dob);
$partner_m_year = getMyanmarYear($partner_dob);

$my_nak_data = getNakkhhat($my_m_year);
$partner_nak_data = getNakkhhat($partner_m_year);
$nak_prediction = getCosmicPrediction($my_nak_data['type'], $partner_nak_data['type']);

$my_day_mian = getMyanmarDayName($my_day_raw);
$partner_day_mian = getMyanmarDayName($partner_day_raw);
$day_match_data = getDayMatchPrediction($my_day_mian, $partner_day_mian, $my_gender, $partner_gender);

// 🔄 [BUG FIXED LOGIC] ဝင်ရောက်ကြည့်ရှုသူ (You) နှင့် Partner ၏ Gender အလိုက် သား/သမီး ခွဲခြားသတ်မှတ်ခြင်း
$my_suffix = (strtoupper(trim($my_gender)) === 'FEMALE') ? 'သမီး' : 'သား';
$partner_suffix = (strtoupper(trim($partner_gender)) === 'FEMALE') ? 'သမီး' : 'သား';
?>

<div class="cosmic-box-container" style="width:100%; max-width:650px; margin:0 auto; background:white; border-radius:24px; padding:30px; border:1px solid var(--border-color); box-shadow:0 10px 25px rgba(255,101,132,0.05);">
    
    <div style="text-align:center; margin-bottom: 30px;">
        <i class="fa-solid fa-star-and-crescent" style="font-size: 45px; color: #9b59b6;"></i>
        <h2 style="font-size:24px; color:var(--text-dark); margin-top:15px;">🔮 Cosmic Match</h2>
        <p style="color:var(--text-muted); font-size:13px; margin-top:5px;">သင်တို့ နှစ်ဦး၏ ဇာတာအလိုအရ လိုက်ဖက်ညီမှု ရလဒ်များ</p>
    </div>

    <div style="border: 1px solid #f2d6dc; border-radius: 20px; padding: 20px; margin-bottom: 25px; background: #fffcfd;">
        <h4 style="color:var(--text-dark); font-size:15px; margin-bottom:15px;"><i class="fa-solid fa-shuttle-space" style="color:#9b59b6;"></i> ၁။ နက္ခတ်တွဲဖက်မှု ရလဒ်</h4>
        
        <div style="display:flex; justify-content:space-around; align-items:center; background:#ffffff; padding:15px; border-radius:16px; border:1px solid #fae1e6; margin-bottom:15px;">
            <div style="text-align:center;">
                <div style="font-size:12px; color:var(--text-muted); font-weight:bold;">You</div>
                <div style="width:50px; height:50px; border-radius:50%; background:<?php echo $my_nak_data['color']; ?>20; color:<?php echo $my_nak_data['color']; ?>; display:flex; align-items:center; justify-content:center; font-size:20px; margin:8px auto;">
                    <i class="fa-solid <?php echo $my_nak_data['icon']; ?>"></i>
                </div>
                <div style="font-size:13px; font-weight:bold; color:var(--text-dark);"><?php echo $my_nak_data['type']; ?></div>
            </div>
            <div style="font-size:20px; color:var(--primary-pink);"><i class="fa-solid fa-heart"></i></div>
            <div style="text-align:center;">
                <div style="font-size:12px; color:var(--text-muted); font-weight:bold;">Partner</div>
                <div style="width:50px; height:50px; border-radius:50%; background:<?php echo $partner_nak_data['color']; ?>20; color:<?php echo $partner_nak_data['color']; ?>; display:flex; align-items:center; justify-content:center; font-size:20px; margin:8px auto;">
                    <i class="fa-solid <?php echo $partner_nak_data['icon']; ?>"></i>
                </div>
                <div style="font-size:13px; font-weight:bold; color:var(--text-dark);"><?php echo $partner_nak_data['type']; ?></div>
            </div>
        </div>
        <p style="color:#555; font-size:13.5px; line-height:1.5; text-align:justify; text-indent: 15px;"><?php echo $nak_prediction; ?></p>
    </div>

    <div style="border: 1px solid #f2d6dc; border-radius: 20px; padding: 20px; background: #fffcfd;">
        <h4 style="color:var(--text-dark); font-size:15px; margin-bottom:15px;"><i class="fa-solid fa-calendar-heart" style="color:var(--primary-pink);"></i> ၂။ နေ့နံအိမ်ထောင်ဖက် တွဲဖက်မှု</h4>
        
        <div style="display:flex; justify-content:space-around; align-items:center; background:#ffffff; padding:15px; border-radius:16px; border:1px solid #fae1e6; margin-bottom:15px;">
            <div style="text-align:center;">
                <div style="font-size:12px; color:var(--text-muted); font-weight:bold;">You</div>
                <div style="font-size:16px; font-weight:bold; color:#fff; background:var(--primary-pink); padding:6px 15px; border-radius:12px; margin-top:8px;">
                    <?php echo $my_day_mian . $my_suffix; ?>
                </div>
            </div>
            <div style="font-size:22px; color:<?php echo $day_match_data['color']; ?>;"><i class="fa-solid fa-hands-holding-heart"></i></div>
            <div style="text-align:center;">
                <div style="font-size:12px; color:var(--text-muted); font-weight:bold;">Partner</div>
                <div style="font-size:16px; font-weight:bold; color:#fff; background:#9b59b6; padding:6px 15px; border-radius:12px; margin-top:8px;">
                    <?php echo $partner_day_mian . $partner_suffix; ?>
                </div>
            </div>
        </div>

        <div style="text-align:center; margin-bottom:12px;">
            <span style="background:<?php echo $day_match_data['color']; ?>; color:white; padding:6px 16px; border-radius:30px; font-size:12px; font-weight:bold; text-transform:uppercase;">
                <?php echo $day_match_data['status']; ?>
            </span>
        </div>

        <p style="color:#555; font-size:13.5px; line-height:1.5; text-align:justify; text-indent: 15px; background:<?php echo $day_match_data['bg']; ?>; padding:15px; border-radius:12px; border: 1px dashed <?php echo $day_match_data['color']; ?>50; margin-bottom:15px;">
            <?php echo $day_match_data['desc']; ?>
        </p>

        <?php if (isset($day_match_data['is_bad']) && $day_match_data['is_bad'] === true): ?>
            <div style="background: #fdfaf4; border-left: 4px solid #f39c12; padding: 15px; border-radius: 8px; margin-top: 15px;">
                <h5 style="color: #b7791f; font-size: 13.5px; margin: 0 0 8px 0; font-weight: bold;">
                    <i class="fa-solid fa-lightbulb"></i> ကြယ်တာရာတို့ထက် ဆန်းကြယ်သော အကြံပြုချက်
                </h5>
                <p style="color: #616161; font-size: 12.5px; line-height: 1.6; margin: 0; text-align: justify;">
                    💡 <strong>သတိပြုရန်-</strong> ရှေးရိုးရာဗေဒင်တွက်ရိုးဆိုသည်မှာ ကြိုတင်ပြင်ဆင် ဆင်ခြင်နိုင်ရန် လမ်းညွှန်ချက်သာ ဖြစ်သည်။ စစ်မှန်သော မေတ္တာတရား၊ တစ်ဦးအပေါ်တစ်ဦး နားလည်ခွင့်လွှတ်ပေးခြင်းနှင့် သည်းခံနိုင်မှုတို့သည် မည်သည့်ကံဆိုးမှုမျိုးကိုမဆို သာလွန်ကျော်လွှားနိုင်ပါသည်။ စကားများတတ်သည့် နေ့နံဖြစ်ပါက "တစ်ယောက်က စိတ်တိုလျှင် တစ်ယောက်က အလျော့ပေးခြင်း"၊ "နားလည်မှု ပေးခြင်း" တို့ဖြင့် ပြေလည်သာယာသော ဘဝခရီးလမ်းကို လက်တွဲထူထောင်နိုင်ကြပါစေသတည်း။
                </p>
            </div>
        <?php endif; ?>
    </div>

</div>