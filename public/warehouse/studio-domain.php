<?php
declare(strict_types=1);
function studio_category_preset(string $categoryId): array {
    $groups = [
        'headguard'=>['combat-boxing-mma-helmets','karate-helmets','kickboxing-helmets','muay-thai-helmets','mma-helmets'],
        'boxing-kit'=>['boxing-shorts'],
        'sambo-set'=>['sambo-uniforms'],
        'mouthguard'=>['mma-mouthguards','combat-boxing-mma-mouthguards','karate-mouthguards','kickboxing-mouthguards','muay-thai-mouthguards'],
        'belt'=>['bjj-belts','judo-belts','karate-belts','sambo-belts'],
        'gi'=>['judo-gi','bjj-gi','karate-gi','sambo-gi','sambo-jackets'],
        'rashguard'=>['bjj-rashguards','combat-boxing-mma-rashguards'],
        'boxing-gloves'=>['combat-boxing-mma-gloves','kickboxing-gloves','muay-thai-gloves'],
        'mma-gloves'=>['combat-boxing-mma-mma-gloves','mma-sparring-gloves'],
        'wraps'=>['combat-boxing-mma-wraps','kickboxing-wraps','muay-thai-wraps','mma-wraps'],
        'karate-gloves'=>['karate-gloves'],
        'footwear'=>['wrestling-shoes', 'combat-boxing-mma-shoes', 'sambo-shoes', 'football-boots', 'football-futsal-shoes', 'basketball-shoes', 'volleyball-shoes']
    ];
    $labels=['headguard'=>'Шлем: крупный план на модели','boxing-kit'=>'Бокс: форма по исходнику','sambo-set'=>'Самбо: куртка и шорты на манекене','mouthguard'=>'Капа: крупный план во рту','wraps'=>'Бинты: рулоны с развёрнутым концом','belt'=>'Пояс: узел на кимоно','gi'=>'Кимоно: невидимый манекен','rashguard'=>'Рашгард: объёмный комплект','boxing-gloves'=>'Перчатки: лицевая и ладонная стороны','mma-gloves'=>'ММА: лицевая и ладонная стороны','karate-gloves'=>'Каратэ: лицевая и ладонная стороны','footwear'=>'Обувь: пара в каталожном ракурсе'];
    foreach($groups as $id=>$categories) if(in_array($categoryId,$categories,true)) return ['id'=>$id,'label'=>$labels[$id]];
    return [];
}
function studio_preset_prompt(string $preset): string {
    if($preset==='footwear') return 'CATEGORY COMPOSITION — FOOTWEAR PAIR: a premium e-commerce catalog photo of the supplied footwear on a pure white seamless background with a soft natural contact shadow. This composition overrides the generic instruction to keep the photographed orientation. Stand both shoes upright on their soles as a left and right pair of the same model, color and size. The front shoe shows its outer side in a clean side profile with the toe pointing left; the second shoe stands slightly behind and to the right at a gentle three-quarter front angle so its toe box, lacing area and collar are visible. Together the pair fills about 85 percent of the frame width. Restore the natural upright shape of soft parts that are folded, collapsed or turned over in the source, such as a folded knit collar or a pressed tongue, using only the construction visible in the photos; do not invent panels, straps, zippers, eyelets or padding. Laces stay as in the source, neatly arranged; do not add laces to a laceless design. Preserve the sole pattern, color blocking, knit texture, overlays, logos and lettering exactly where the source shows them, for example a side logo or heel lettering; areas that are plain in the source stay plain. Sewn-in size labels stay inside the shoe; remove only loose packaging such as paper stuffing or hang tags. If the source shows a single shoe, show that one shoe in side profile. No feet, socks, boxes, props or added text. ';
    if($preset==='boxing-kit') return 'CATEGORY COMPOSITION — BOXING KIT: show the source-evidenced boxing garment pieces front-facing on a white studio background. If both are supplied, align the actual singlet above the actual shorts, with subtle natural volume and both pieces fully visible. If only one piece is supplied, center it alone. No visible person, mannequin, hanger or added styling pieces. When preserving the exact cut or markings requires it, keep the original flat-lay arrangement and clean the background only. ';
    if($preset==='sambo-set') return 'CATEGORY COMPOSITION — SAMBO UNIFORM SET: the jacket and shorts evidenced in the selected source images belong to ONE product set. Present the actual sambo jacket and its matching actual shorts together upright as if worn by an invisible athlete, jacket naturally above the shorts, with realistic fabric volume. No visible person, mannequin, hanger or stand. Keep authentic short sambo jacket cut, lapels and belt loops; shorts must remain shorts, never turn them into full-length judo trousers. Preserve actual source colors, material, patches and exact construction. If a separate belt is visible in the selected sources, tie that exact belt at the waist, preserving its color and genuine label; otherwise do not invent a belt. Include each evidenced set component once. If the shorts are not visible in any selected source, do not invent their shape or design; the owner should supply a photo showing them. White background, soft studio light and subtle shadow, full set visible with modest margins in a portrait frame. ';

    if($preset==='mouthguard') return 'CATEGORY COMPOSITION — MOUTHGUARD IN USE: create a gritty, high-impact photorealistic close-up of one fictional adult fighter wearing this exact source mouthguard. FRAMING: extreme close-up of the mouth; the open mouth spans about 75–85 percent of the image width. The lower part of the nose may be cut by the top edge and the chin by the bottom edge; no eyes, no full face and no identifiable real person. EXPRESSION: an intense fighter\'s clench — jaw tight, lips drawn back in a determined snarl so the mouthguard and the lower teeth biting against it are clearly visible. The guard is seated on the correct dental arch as evidenced by its design; lower teeth may remain naturally visible for an upper-only guard. Do not convert an upper-only guard into a double-arch design. FIT: the guard sits snugly over the upper teeth and gums and covers them completely; no upper tooth edges show above it or through it. Mouthguard is the main focal point, sharply detailed, realistic proportions relative to the teeth; if the source shows a front logo or print, keep it facing the camera, and if the source front is plain, it stays plain. Preserve source color, material translucency, shape, vents and actual markings; do not copy UFC or another reference brand. No invented teeth impressions, straps or logos. Adding this fictional adult lower face is required display context even when the sources show only the product, overriding generic instructions to avoid extra display props or to show the isolated full item. LIGHT AND BACKGROUND — overrides the generic white studio background and soft lighting for this composition: dramatic directional side light with deep shadows, dark charcoal background or vignette, high contrast, realistic skin texture with stubble and a light sweat sheen. No blood, injury or gore, no advertising captions or watermarks. ';

    if($preset==='wraps') return 'CATEGORY COMPOSITION — HAND WRAPS: SOURCE STRUCTURE IS THE HIGHEST PRIORITY, ABOVE THE SUGGESTED STUDIO ARRANGEMENT. Edit these exact photographed wraps; do not replace them with a generic hand-wrap product. Preserve the actual band width and thickness, weave, seam layout, rolled diameter and coil density, visible fastening shape, thumb loops and flexible end construction. Preserve the observed number of rolls and the exact count, position, dimensions and attachment of each visible sewn label. A plain roll or end must stay plain: do not clone the visible label onto the second roll, enlarge a label into a cuff, duplicate branding, add a long tail, invent velcro, straps or a thumb loop. Hidden surfaces are not evidence for a second logo. Clean studio composition on pure white, realistic soft light and a subtle contact shadow. For an evidenced pair, one roll may sit on its side in front and the other slightly behind only when that rearrangement can be made without inventing unseen product structure. Show a short end gently unrolled ONLY if that actual end and fastening are clearly visible in the selected sources; otherwise retain its photographed rolled/folded state. If only one wrap is evidenced, keep one wrap. When re-staging would require guessing hidden construction or label placement, preserve the source arrangement and viewing angles instead. Composition may differ from the example to preserve product identity. Match source color and material; do not copy Hayabusa or any reference brand or lettering. Remove only external packaging; retain actual sewn labels. No hands, arms, models, extra props, invented captions or watermarks. Keep all supplied pieces visible with modest safe margins in the vertical frame.';

    if($preset==='belt') return 'CATEGORY COMPOSITION — BELT CLOSE-UP: MANDATORY RE-STAGING, NOT BACKGROUND REMOVAL. Unfold and untie any packaged or folded input belt, then tie that same belt around a neutral white gi waist. The input pose is reference data only, not the required output pose. A folded belt standing alone on white is NOT an acceptable result for this template. Adding this unbranded supporting gi is expressly required even when no gi is in the source photos; this is a display prop, not an extra product for sale. Preserve the belt material and markings while changing its flexible configuration. This requirement overrides generic instructions to preserve the photographed arrangement, quantity of display props or full-product framing. No person, head or hands. Now frame a tight waist-level catalog photograph of the actual belt tied in a natural flat martial-arts knot around a neutral unbranded white gi on an invisible torso. The knot is central, the belt runs horizontally and both ends hang diagonally down, with the actual sewn brand patch visible when present in the sources. This waist crop intentionally excludes the head and legs; give the knot and belt ends comfortable margins. The supporting gi is only a neutral display prop, not another product. SOURCE-EVIDENCED BELT ENDS ONLY: never add a black rank panel, white rank stripe, contrasting end cap, tape, badge or second label merely because it is common on BJJ belts. Retain such features ONLY when clearly visible on that same part of this actual source belt. A plain source end stays plain, using the source belt color and stitching. Do not mirror the branded end onto the other end or transfer markings between ends. When a belt end is hidden, continue the base fabric rather than inventing a contrasting rank panel. Preserve the source belt color and genuine markings; never copy an orange reference color. No advertising text, dimension boxes, watermarks or added federation/store logos. Remove external packaging bands. ';
    if($preset==='gi') return 'CATEGORY COMPOSITION — GI GHOST MANNEQUIN: display the actual martial-arts uniform upright with realistic body volume on an invisible mannequin, arms slightly separated and sleeves relaxed. No person, skin, stand, hanger or visible mannequin. SOURCE SET INVENTORY HAS PRIORITY OVER THE CATEGORY NAME: if the selected sources show a jacket together with shorts, the output MUST contain that exact jacket AND those exact shorts together, both fully visible, arranged upright as worn by the same invisible athlete. Preserve shorts length, waistband, side trim and actual lettering; never substitute long trousers or omit shorts, including for products still categorized as a sambo jacket. If the sources show trousers instead, include those actual trousers. Include only the garment components evidenced in selected sources. Show a jacket alone only if no shorts or trousers are visible in any selected source. Keep the real shorter sambo jacket cut. Preserve the actual discipline-specific cut, collar, lapels, weave, patches and source color; do not convert karate fabric into judo fabric. INCLUDED BELT: if a separate martial-arts belt is clearly visible next to or with this uniform in the selected source images, include that exact belt tied in a natural flat knot around the jacket waist, with two ends hanging naturally. Unfold it if necessary and retain its actual color, width, fabric, sewn label and source-evidenced rank markings. Do not leave the included belt lying separately or omit it. This is re-staging an evidenced piece of the same product set, not adding a new accessory. If no separate belt is visible in the selected sources, do not invent or add one. Thin side ties sewn into a karate jacket are jacket closures, not a separate rank belt; do not turn them into one. Never infer belt color or add rank stripes from the example or from martial-arts conventions. Show every supplied garment fully with margins on a pure white background. ';
    if($preset==='rashguard') return 'CATEGORY COMPOSITION — RASHGUARD GHOST SET: show the actual rashguard upright, naturally filled out by an invisible torso with sleeves slightly apart and its exact print fully visible. If the same product sources also explicitly show matching shorts, display those naturally aligned below the top. If leggings are also explicitly present, place them separately beside the top and shorts with a clear gap. Include ONLY garment pieces evidenced by the product sources; a top-only source must yield a top-only image. Do not create matching shorts, leggings, bodies or extra duplicate pieces. Preserve exact print placement, logos, sleeve length and colors. White background, balanced spacing, no person or mannequin. ';
    if(!in_array($preset,['boxing-gloves','mma-gloves','karate-gloves'],true))return '';
    return 'CATEGORY COMPOSITION — GLOVE PAIR: arrange the supplied pair upright in a compact staggered studio composition. One glove is in the foreground showing its outer logo/knuckle side at a gentle three-quarter angle; the other is slightly above and behind, showing its palm side. Both are fully visible with margins, no hands, stands or floating extra parts, pure white background and a soft natural contact shadow. Use front and palm evidence from the source photographs; do not invent hidden graphics. Preserve actual glove construction: closed padded fingers for boxing, open fingers only for actual MMA gloves, and the actual shape of karate mitts. Never copy a reference brand, color or certification badge. Keep the source product quantity; if only one glove is evidenced, show one glove rather than inventing a pair. ';
}
function studio_options(array $input): array {
    $mode = $input['mode'] ?? 'white'; $view = $input['view'] ?? 'front'; $model = $input['model'] ?? 'man';
    if (!in_array($mode, ['white','ghost','model','category'], true) || !in_array($view, ['front','back','side','three-quarter'], true) || !in_array($model, ['man','woman'], true)) throw new DomainException('Неверные настройки студии.', 400);
    $text = $input['instructions'] ?? '';
    if (!is_string($text) || strlen($text)>4000 || !preg_match('//u',$text) || preg_match_all('/./us',$text)>1000) throw new DomainException('Пожелания: не более 1000 символов.',400);
    if (($input['confirmed'] ?? false)!==true) throw new DomainException('Подтвердите платную обработку.',400);
    if (in_array($view,['back','side'],true) && ($input['viewConfirmed'] ?? false)!==true) throw new DomainException('Подтвердите наличие выбранного ракурса на исходниках.',400);
    return ['mode'=>$mode,'view'=>$view,'model'=>$model,'instructions'=>trim($text)];
}

function studio_is_headguard_category(string $id): bool {
 return in_array($id,['combat-boxing-mma-helmets','karate-helmets','kickboxing-helmets','muay-thai-helmets','mma-helmets'],true);
}
function studio_headguard_portrait(array $job): bool {
 return in_array($job['options']['mode']??'', ['category','model'],true) && (studio_category_preset($job['categoryId']??'')['id']??'')==='headguard';
}
function studio_headguard_prompt(array $job): string {
 return <<<'PROMPT'
Создай фотореалистичный рекламный спортивный портрет взрослого спортсмена в ТОЧНОМ шлеме с исходных фотографий.

ТОВАР. Фотографии товара — единственный источник его конструкции, цвета, материала и маркировки. Определи правильные верх, низ, перед и положение при ношении по всему изделию. Товар на фото может лежать перевёрнутым, боком или раскрытым: разверни весь шлем вместе с нашивками, отделкой и креплениями, а не вставляй лицо в случайный проём лежащего изделия.

Сохрани реальные детали, их количество, форму, толщину, соединения и открытые участки. Раздельные накладки остаются раздельными, перемычки остаются перемычками. Решётку, защитный щиток, бампер, подбородочную защиту и любую фурнитуру показывай только при их наличии на исходнике, сохраняя именно их исходную конструкцию. Ничего не добавляй и не убирай ради привычного силуэта или видимости лица. Не переноси и не перерисовывай логотипы.

ПОСАДКА. Голова находится внутри шлема и соответствует его внутреннему объёму. Опорная набивка естественно прилегает к своим участкам головы; выступающие защитные элементы сохраняют зазор перед лицом. Глаза располагаются в предусмотренном проёме. Ремни проходят между реальными точками крепления. Допустимы естественные регулировка и деформация мягких деталей при надевании, без изменения конструкции. Не должно быть пересечений кожи и защиты, плавающих деталей или выдуманных застёжек.

СТИЛЬ. Плотный крупный план от макушки до верхних плеч, весь шлем в кадре. Сильная спортивная собранность: напряжённый взгляд, сведённые брови, сжатая челюсть, рот закрыт. Эмоция видна только через реальные проёмы шлема; не раскрывай и не убирай защиту ради эмоции. Выразительный направленный свет, реалистичная кожа, нейтральный тёмно-серый фон, точные цвета товара. Обнажённые верхние плечи, без добавленной одежды, украшений, экипировки, рекламных надписей и водяных знаков.

ЛИЦО. Лицо спортсмена анатомически целое: глаза, нос, губы и подбородок видны везде, где реальный шлем оставляет их открытыми, и закрыты только деталями самого шлема. Не стирай, не сглаживай и не дорисовывай черты лица, чтобы подогнать его под шлем.

Точность исходного товара, целое лицо и физически правдоподобная посадка имеют приоритет над эмоцией и художественным эффектом.
PROMPT
 .(($job['options']['instructions']??'')!==''?"\nПожелания к кадру, с сохранением конструкции товара: ".$job['options']['instructions']:'');
}

function studio_image_fields(array $job): array {
 $trial=($job['comparisonTrial']??false)===true;
 // gpt-image-1.5 was shut down by OpenAI on 2026-12-01; Sunburst is its replacement for precise edits.
 // Newer models reject input_fidelity, so it is no longer sent.
 $fields=['model'=>'gpt-image-2.6-sunburst','prompt'=>studio_prompt($job),'quality'=>'medium','size'=>'1024x1536','background'=>'opaque','output_format'=>'png','n'=>'1'];
 return $fields;
}
function studio_reserve(array &$s,array $input): array {
    $trial=$input['comparisonTrial']??false;if(!is_bool($trial))throw new DomainException('Неверный режим сравнения.',400);
    $options=studio_options($input);$id=$input['id']??'';$request=$input['requestId']??'';
    if (!is_string($request)||!preg_match('/^[a-zA-Z0-9-]{20,80}$/D',$request)) throw new DomainException('Неверный запрос студии.',400);
    if(!is_string($id)||$id===''||strlen($id)>80)throw new DomainException('Неверная карточка.',400);
    $p=$s['products'][$id]??null;
    if (!$p||$p['status']==='trashed') throw new DomainException('Товар недоступен.',404);
    if(studio_is_headguard_category($p['categoryId']??'')&&$options['mode']==='ghost')throw new DomainException('Для шлема выберите на модели, кадр категории или белый фон.',400);
    if (($input['revision']??null)!==$p['revision']) throw new DomainException('Товар изменился. Обновите карточку.',409);
    if (isset($p['studioRequests'][$request])) throw new DomainException('Этот запуск уже зарегистрирован. Обновите карточку: повтор автоматически не выполняется.',409);
    if (count($p['studioResults']??[])>=8) throw new DomainException('Сначала примите или отклоните сохранённые результаты студии (до 8).',409);
    if (count($p['photos'])<1||count($p['photos'])>8) throw new DomainException('Нужно от 1 до 8 фото одного товара.',400);
    if($options['mode']==='category' && !studio_category_preset($p['categoryId']??'')) throw new DomainException('Для этой категории пока нет шаблона. Выберите белый фон.',400);
    $sourceIds=array_key_exists('sourceIds',$input)?$input['sourceIds']:$p['photos'];
    if(!is_array($sourceIds)||count($sourceIds)<1||count($sourceIds)>8||count(array_unique($sourceIds,SORT_REGULAR))!==count($sourceIds))throw new DomainException('Выберите от 1 до 8 разных исходников.',400);
    foreach($sourceIds as $sourceId)if(!is_string($sourceId)||!in_array($sourceId,$p['photos'],true))throw new DomainException('Выбранный исходник не принадлежит карточке.',403);
    // Rotation the owner set on a source photo in the card (90° steps); the browser sends that rotated copy.
    $rotations=$input['sourceRotations']??[];if(!is_array($rotations))throw new DomainException('Неверный поворот исходников.',400);
    $sourceRotations=[];foreach($rotations as $photoId=>$angle){if(!is_string($photoId)||!in_array($photoId,$sourceIds,true)||!in_array($angle,[0,90,180,270],true))throw new DomainException('Неверный поворот исходников.',400);if($angle)$sourceRotations[$photoId]=$angle;}
    if(studio_is_headguard_category($p['categoryId']??''))foreach($sourceIds as $photoId)if(in_array($s['photos'][$photoId]['studio']['mode']??'', ['model','ghost','category'],true))throw new DomainException('Снимите выбор с ранее созданного портрета шлема. Для обработки используйте реальное фото товара.',400);
    $portrait=studio_headguard_portrait(['options'=>$options,'categoryId'=>$p['categoryId']??'']);
    if($portrait&&$options['view']!=='front')throw new DomainException('Новый портрет шлема поддерживает вид спереди. Выберите его перед запуском.',400);
    if($portrait)foreach($sourceIds as $photoId)if(empty($s['photos'][$photoId]['original'])||isset($s['photos'][$photoId]['studio']))throw new DomainException('Для портрета шлема нужны оригиналы товара, а не принятые ИИ-результаты. Загрузите оригинал заново.',400);
    if($trial){
     if(!$portrait||count($sourceIds)!==1)throw new DomainException('Для теста выберите один исходник шлема и режим на модели или кадр категории.',400);
     if(($input['comparisonConfirmed']??false)!==true)throw new DomainException('Подтвердите один платный тест другого генератора.',400);
     foreach($p['studioRequests']??[] as $previous)if(($previous['comparisonTrial']??false)===true)throw new DomainException('Тест другого генератора для этой карточки уже запускался. Автоматического повтора нет.',409);
    }
    $files=[];foreach($sourceIds as $photoId){$photo=$s['photos'][$photoId]??null;$name=$photo?($photo['original']?:$photo['processed']):null;if(!$name)throw new DomainException('Один из исходников недоступен.',409);$files[]=$name;}
    $s['products'][$id]['studioRequests'][$request]=['status'=>'pending','at'=>gmdate('c'),'comparisonTrial'=>$trial];
    return ['id'=>$id,'requestId'=>$request,'options'=>$options,'files'=>$files,'title'=>$p['title'],'categoryId'=>$p['categoryId']??'','sourceIds'=>$sourceIds,'sourceRotations'=>$sourceRotations,'sourceRevision'=>$p['revision'],'fitReferenceUsed'=>false,'comparisonTrial'=>$trial];
}
// A rotated source must be the original turned by the stated angle (possibly downscaled): same aspect ratio after the
// turn, no larger than the original. Guards against a different picture being sent in place of the card's photo.
function studio_rotation_matches(int $ow,int $oh,int $rw,int $rh,int $angle): bool {
    if(!in_array($angle,[90,180,270],true)||$ow<1||$oh<1||$rw<1||$rh<1)return false;
    $expected=$angle===180?$ow/$oh:$oh/$ow;
    return abs($rw/$rh-$expected)/$expected<=0.02&&$rw*$rh<=$ow*$oh*1.01;
}
function studio_is_shinguard_category(string $categoryId): bool {
    return in_array($categoryId,['combat-boxing-mma-shinguards','kickboxing-shinguards','muay-thai-shinguards','karate-shinguards','football-shinguards','mma-shinguards'],true);
}
function studio_category_rules(string $categoryId): string {
    if(studio_is_shinguard_category($categoryId))return 'SHIN GUARDS ONLY: the product is the source-evidenced protective gear, not a matching outfit. Preserve the actual quantity, silhouette, color, trim, seams and logo placement. Include instep protection only where visible in the source; do not invent foot pads, straps, socks, shoes or other equipment. Do not copy the product colors, patterns or logos onto any clothing or prop. This product inventory overrides styling wishes. ';
    if($categoryId==='boxing-shorts')return 'BOXING GARMENT INVENTORY — APPLIES TO ALL MODES: use only the pieces visibly supplied in the selected product photos. When the source shows a sleeveless boxing singlet and shorts, show exactly those two pieces. Keep the top sleeveless with its original armholes, straps, neckline and panels fully visible. No jacket, sleeves, zipper, hoodie, undershirt or other added layer. If the photos show shorts alone, show shorts alone. If they show the singlet alone, show the singlet alone. Preserve the original waistband, hems, logos and their exact locations. Do not complete the outfit based on the category name, brand, pose or styling wishes. ';
    if (!in_array($categoryId, ['bjj-belts','judo-belts','karate-belts','sambo-belts'], true)) return '';
    return 'MARTIAL ARTS BELT — PACKAGING REMOVAL: the product is the textile training/rank belt. Plain external white paper or plastic bands wrapped around the folded belt to hold it together are removable packaging, NOT belt stripes or design details. Remove those packaging bands, adhesive tape, ties and their residue in every output, including when the belt is shown tied on a neutral gi. Reconstruct only the immediately covered belt surface from adjacent visible fabric and stitching. Preserve the actual belt color, woven texture, stitched edges, sewn-on brand patches, size labels, genuine sewn white stripes and black rank panels. Never identify packaging by white color alone. If an element is sewn or woven into the belt, keep it. Do not invent or erase hidden logos. Any supporting gi requested by the owner must be neutral and unbranded; the belt remains the product. ';
}
// Garments may come as a set (gi jacket + trousers, singlet + shorts), so their rules guard every supplied piece.
// Equipment (helmets, gloves, pads, protection, balls, bags...) must never be "completed" with clothing: its rules
// do not mention sets or garments at all, because such words alone make the image model add them.
function studio_is_garment_category(string $categoryId): bool {
    if(in_array(studio_category_preset($categoryId)['id']??'',['gi','sambo-set','boxing-kit','rashguard'],true))return true;
    return preg_match('/-(?:gi|shorts|pants|spats|rashguards|uniforms?|jackets|singlets)$/',$categoryId)===1;
}
function studio_source_rules(string $categoryId): string {
    $noText='NO NEW TEXT: never add letters, words, numbers or logos to any surface that does not show them in the source photographs. ';
    if(studio_is_garment_category($categoryId))return 'Create ONE photorealistic e-commerce product image. ALL attached images show ONE SAME product or its supplied multi-piece set from different views. Use the visible source photographs to determine the supplied pieces and their count. Use every selected input as evidence. Preserve every evidenced set component; never drop the shorts or other supplied garment to simplify the composition. Do not assemble extra garments that are absent from the selected sources. Image 1 is the primary identity reference. Preserve the real color, fabric texture, construction, seams, logos, lettering, print positions, hem length, proportions and quantity. IDENTITY AND MARKING FIDELITY HAS PRIORITY OVER RE-STAGING: edit the photographed product rather than redesigning or replacing it. Keep every visible logo, sewn patch and printed inscription on its original garment component and original fabric panel, at its source-relative position, scale, orientation and attachment. Move markings only with the underlying fabric as it drapes; do not relocate them for visibility or symmetry. Preserve original lettering, spelling, colors and patch shape; do not retype, translate, straighten, complete obscured text, invent a brand, duplicate a patch or transfer jacket labels onto shorts. A printed waistband or side stripe must remain on that same waistband or side stripe, never become lettering on the leg hem. Hidden surfaces provide no evidence for additional logos. If a proposed pose would require guessing or redrawing markings, retain the photographed pose and viewing angle and change only the background and lighting. Product identity takes priority over the mannequin pose.  Do not replace the product or invent accessories, pockets, drawstrings or branding. '.$noText;
    return 'Create ONE photorealistic e-commerce product image. ALL attached images show the SAME single product from different views. Use every selected input as evidence. PRODUCT INVENTORY — EQUIPMENT: the product is exactly the item or items visible in the source photographs, in the same quantity. Do not add any clothing, garment, other sports equipment, accessory, prop or outfit, and do not complete a set based on the category, title or styling wishes. Image 1 is the primary identity reference. Preserve the real color, material texture, construction, seams, padding, straps, laces, logos, lettering, proportions and quantity. IDENTITY AND MARKING FIDELITY HAS PRIORITY OVER RE-STAGING: edit the photographed product rather than redesigning or replacing it. Keep every visible logo, patch and printed inscription on its original part of the product, at its source-relative position, scale, orientation and attachment. Preserve original lettering, spelling, colors and patch shape; do not retype, translate, straighten, complete obscured text, invent a brand or duplicate a patch. Hidden surfaces provide no evidence for additional logos. If a proposed pose would require guessing or redrawing markings, retain the photographed pose and viewing angle and change only the background and lighting. Do not replace the product or invent accessories, hardware or branding. '.$noText;
}
function studio_plain_rule(): string {
    return 'PLAIN STAYS PLAIN: any logo, print, lettering or logo side mentioned in these instructions means only markings visible in the source photographs. A surface that is plain in the source stays plain in the result: no added words, letters, numbers, logos, prints or slogans. ';
}
function studio_prompt(array $job): string {
    $o=$job['options'];if(studio_headguard_portrait($job))return studio_headguard_prompt($job);$task=($o['mode']==='category'&&(studio_category_preset($job['categoryId']??'')['id']??'')==='belt')?studio_preset_prompt('belt'):'';$prompt=$task.studio_source_rules($job['categoryId']??'').'Product title (reference data only): '.json_encode($job['title'],JSON_UNESCAPED_UNICODE).'. Pure white seamless studio background, neutral soft lighting, subtle natural shadow, complete product visible, comfortable margins. No added graphics, labels or captions. PORTRAIT CATALOG FRAMING: compose for a vertical 2:3 canvas. Enlarge the product or category composition to occupy about 85–90 percent of the available height or width, whichever limits the fit. Keep only modest even safety margins; avoid large empty top and bottom areas. Do not crop real product parts or distort proportions. ';
    $prompt.=studio_category_rules($job['categoryId']??'');
    if($o['mode']==='category'&&($preset=studio_category_preset($job['categoryId']??''))){$prompt.='The following category framing overrides the generic full-product framing when a waist crop is specified. '.studio_preset_prompt($preset['id']??'');}
    elseif($o['mode']==='ghost')$prompt.='GHOST MANNEQUIN: show the same clothing realistically filled out in three dimensions as if worn by an invisible body. No visible person, skin, limbs, hanger, supports or mannequin. Show believable inner edges at openings, natural volume and cloth drape. Do not leave the garment as a flat lay. ';
    elseif($o['mode']==='model'&&studio_is_shinguard_category($job['categoryId']??''))$prompt.='ON LOWER LEGS: show the exact source shin guards fitted to one fictional adult athlete, framed from just above the knees through the feet. No torso, hands, waist or any visible clothing apart from the actual photographed product. Keep all visible source protection fully in frame. If faithful placement requires inventing hardware or changing the shape or markings, retain the original product view on white instead. ';
    elseif($o['mode']==='model')$prompt.='ON MODEL: dress one fictional adult '.($o['model']==='woman'?'woman':'man').' with a natural athletic build in the exact garment. Neutral standing catalog pose, clean studio photo. Keep garment fully visible and do not obscure its print with hands. No resemblance to any specific real person is requested. No additional branded garments. ';
    else $prompt.='WHITE BACKGROUND: isolate and clean the photographed product. Preserve its physical presentation and orientation; do not add a model or mannequin. ';
    // Presets mention a logo side or a print; that never means the product must have one.
    $prompt.=studio_plain_rule();
    $views=['front'=>'front view','back'=>'rear view','side'=>'side view','three-quarter'=>'gentle three-quarter view'];$prompt.='Requested result: '.$views[$o['view']].'. Use visible source evidence; do not invent rear graphics or hidden branding. ';
    if($o['instructions']!=='')$prompt.="\nREQUIRED PRESENTATION EDITS:\n".$o['instructions']."\nApply these while preserving the real product identity, true colors and white background.";
    return $prompt;
}
function studio_store_result(array &$s,array $job,string $photoId,string $file,array $usage=[]): void {
    $id=$job['id'];if(!isset($s['products'][$id]))throw new DomainException('Карточка удалена во время обработки.',409);
    $s['photos'][$photoId]=['owner'=>$s['products'][$id]['owner']??WAREHOUSE_OWNER,'name'=>'studio.png','original'=>null,'processed'=>$file,'approved'=>false,'studio'=>['mode'=>$job['options']['mode'],'presetLabel'=>$job['options']['mode']==='category'?(studio_category_preset($job['categoryId']??'')['label']??''):null,'view'=>$job['options']['view'],'model'=>$job['options']['model'],'pipelineVersion'=>studio_headguard_portrait($job)?'headguard-simple-v1':'standard','imageModel'=>$job['imageModel']??'gpt-image-2.6-sunburst','quality'=>$job['imageQuality']??'medium','comparisonTrial'=>($job['comparisonTrial']??false)===true,'promptSha256'=>$job['promptSha256']??null,'sourceFingerprints'=>$job['sourceFingerprints']??[],'sourceRotations'=>$job['sourceRotations']??[],'promptVersion'=>studio_headguard_portrait($job)?'headguard-source-v4':null,'manualReviewRequired'=>studio_headguard_portrait($job),'integrityReview'=>$job['integrityReview']??null,'sourceInventory'=>$job['sourceInventory']??null,'fitReferenceUsed'=>!empty($job['fitReferenceUsed']),'outputSize'=>'1024x1536','sourceCount'=>count($job['sourceIds']),'sourceRevision'=>$job['sourceRevision'],'createdAt'=>gmdate('c'),'usage'=>$usage]];
    $s['products'][$id]['studioResults'][]=$photoId;$s['products'][$id]['studioRequests'][$job['requestId']]['status']='complete';$s['products'][$id]['revision']++;$s['products'][$id]['updatedAt']=gmdate('c');
}
function studio_decide(array &$s,array $input): array {
    $id=$input['id']??'';$photoId=$input['photoId']??'';$decision=$input['decision']??'';$p=$s['products'][$id]??null;
    if(!$p||$p['status']==='trashed'||!in_array($photoId,$p['studioResults']??[],true))throw new DomainException('Результат недоступен.',404);
    if(($input['revision']??null)!==$p['revision'])throw new DomainException('Карточка изменилась. Обновите список.',409);
    if(!in_array($decision,['replace','append','discard'],true))throw new DomainException('Неверное действие.',400);
    $photo=$s['photos'][$photoId]??null;if(!$photo||!$photo['processed'])throw new DomainException('Файл результата недоступен.',409);
    if($decision!=='discard'&&($photo['studio']['pipelineVersion']??'')==='headguard-v4'&&($photo['studio']['integrityReview']['passed']??false)!==true)throw new DomainException('Этот результат не прошёл проверку соответствия товару.',409);
    if($decision!=='discard'&&studio_is_headguard_category($p['categoryId']??'')&&in_array($photo['studio']['mode']??'', ['model','ghost','category'],true)&&($photo['studio']['pipelineVersion']??'')!=='headguard-simple-v1')throw new DomainException('Этот вариант создан прежним процессом. Используйте новый кадр по исходнику товара.',409);
    if($decision==='append'&&count($p['photos'])>=8)throw new DomainException('В карточке уже 8 фото.',409);
    $candidates=[];
    if($decision==='discard')$candidates[]=$photoId;
    else { $s['photos'][$photoId]['approved']=true;if($decision==='replace'){$candidates=$p['photos'];$s['products'][$id]['photos']=[$photoId];}else $s['products'][$id]['photos'][]=$photoId;
      if($p['status']==='published')$s['products'][$id]['status']='review';
    }
    $s['products'][$id]['studioResults']=array_values(array_filter($p['studioResults'],fn($x)=>$x!==$photoId));$s['products'][$id]['revision']++;$s['products'][$id]['updatedAt']=gmdate('c');
    $used=[];foreach($s['products'] as $item)foreach(array_merge($item['photos'],$item['studioResults']??[]) as $ref)$used[$ref]=true;
    $garbage=[];foreach($candidates as $ref){if(isset($used[$ref])||!isset($s['photos'][$ref]))continue;foreach(['original','processed'] as $kind)if(!empty($s['photos'][$ref][$kind]))$garbage[]=$s['photos'][$ref][$kind];unset($s['photos'][$ref]);}
    return $garbage;
}
function studio_multipart($stream,array $fields,array $images,string $boundary): void {
    foreach($fields as $name=>$value){$part="--$boundary\r\nContent-Disposition: form-data; name=\"$name\"\r\n\r\n$value\r\n";if(fwrite($stream,$part)!==strlen($part))throw new RuntimeException('Не удалось подготовить запрос.');}
    foreach($images as $i=>$image){$header="--$boundary\r\nContent-Disposition: form-data; name=\"image[]\"; filename=\"reference-$i\"\r\nContent-Type: ".$image['mime']."\r\n\r\n";if(fwrite($stream,$header)!==strlen($header))throw new RuntimeException('Не удалось подготовить запрос.');$input=fopen($image['path'],'rb');if(!$input)throw new RuntimeException('Исходник недоступен.');try{if(stream_copy_to_stream($input,$stream)===false)throw new RuntimeException('Не удалось прочитать исходник.');}finally{fclose($input);}fwrite($stream,"\r\n");}
    fwrite($stream,"--$boundary--\r\n");rewind($stream);
}

// Which field the provider rejected: only its machine-readable code, type and parameter name, each limited to a short
// identifier. The provider's free-text message never reaches the client.
function studio_provider_detail($body,int $status): array {
    $error=is_string($body)?(json_decode($body,true)['error']??null):null;$clean=fn($v)=>is_string($v)&&preg_match('/^[A-Za-z0-9_.\[\]-]{1,60}$/D',$v)?$v:null;
    return ['http'=>$status,'code'=>$clean($error['code']??null),'type'=>$clean($error['type']??null),'param'=>$clean($error['param']??null)];
}
function studio_provider_note(array $d): string {
    $parts=[];if($d['code'])$parts[]='код '.$d['code'];if($d['param'])$parts[]='параметр '.$d['param'];if(!$d['code']&&$d['type'])$parts[]='тип '.$d['type'];if($d['http'])$parts[]='HTTP '.$d['http'];
    return $parts?' Ответ OpenAI: '.implode(', ',$parts).'.':'';
}
// Only fixed diagnostic labels leave this process. Never expose provider bodies or credentials.
function studio_failure(string $stage,int $status,int $curlError,$providerCode): array {
    $reason=$stage;
    if($stage==='provider'){
        if($curlError===28)$reason='timeout';
        elseif($curlError!==0)$reason='connection';
        elseif(in_array($providerCode,['insufficient_quota','billing_hard_limit_reached'],true)||$status===402)$reason='quota';
        elseif($status===401)$reason='authorization';
        elseif($status===403||$status===404)$reason='model_access';
        elseif($status===429)$reason='rate_limit';
        elseif(in_array($providerCode,['content_policy_violation','moderation_blocked'],true))$reason='moderation';
        elseif($status===400||$status===413||$status===422)$reason='provider_input';
        elseif($status>=500)$reason='provider_unavailable';
    }
    $messages=[
        'inspection'=>'Не удалось проверить исходники. Генерация изображения не запускалась; анализ мог быть оплачен.',
        'verification'=>'Генерация ответила, но проверка результата не завершена. Фото не принято. Запуск мог быть оплачен.',
        'setup'=>'На сервере недоступны расширения для обработки фото. Запрос к Images API не отправлен.',
        'key'=>'Ключ Images API не настроен на сервере. Запрос не отправлен.',
        'storage'=>'Закрытое хранилище недоступно. Запрос к Images API не отправлен.',
        'prepare'=>'Сервер не смог подготовить исходники. Запрос к Images API не отправлен.',
        'timeout'=>'Images API не ответил вовремя. Статус генерации неизвестен.',
        'connection'=>'Связь с Images API прервалась. Статус генерации неизвестен.',
        'quota'=>'Images API отклонил запрос из-за квоты или настроек оплаты.',
        'authorization'=>'Images API отклонил ключ. Нужно проверить настройки доступа.',
        'model_access'=>'Images API не предоставил доступ к модели обработки фото.',
        'rate_limit'=>'Images API временно ограничил частоту запросов.',
        'moderation'=>'Images API отклонил содержимое запроса. Проверьте выбранные фото и пожелания.',
        'provider_input'=>'Images API не принял параметры или исходники. Для диагностики нужен код ошибки.',
        'provider_unavailable'=>'На стороне Images API возникла ошибка.',
        'provider'=>'Images API не завершил запрос. Для диагностики нужен код ошибки.',
        'decode'=>'Images API ответил, но результат не удалось прочитать как PNG.',
        'save'=>'Images API вернул фото, но сервер не смог сохранить результат. Генерация могла быть оплачена.',
    ];
    return ['reason'=>$reason,'message'=>$messages[$reason]??$messages['provider']];
}
