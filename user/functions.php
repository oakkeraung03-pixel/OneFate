<?php
// JSON Key ဖိုင်ကို လုံခြုံတဲ့နေရာမှာ ထားပြီး path မှန်အောင်ညှိပါ
putenv('GOOGLE_APPLICATION_CREDENTIALS=' . __DIR__ . '/../config/onefate-ai-bad600415591.json');

use Google\Cloud\Vision\V1\ImageAnnotatorClient;

function checkImageSafety($imagePath) {
    if (!file_exists($imagePath)) return true;

    try {
        $imageAnnotator = new ImageAnnotatorClient();
        $image = file_get_contents($imagePath);
        
        $response = $imageAnnotator->safeSearchDetection($image);
        $safe = $response->getSafeSearchAnnotation();
        $imageAnnotator->close();

        // Adult content ကို စစ်မယ် (4 သို့မဟုတ် 5 ဖြစ်နေရင် မသင့်တော်ဘူး)
        if ($safe->getAdult() >= 4) {
            return false; 
        }
        return true; 
    } catch (Exception $e) {
        return true; // Error တက်ရင်လည်း ပုံကို တင်ခွင့်ပေးလိုက်ပါ (Website ပိတ်မသွားစေဖို့)
    }
}