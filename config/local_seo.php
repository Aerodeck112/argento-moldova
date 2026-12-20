<?php

// Paginile locale „Livrare în …”: câte una pentru fiecare raion și municipiu deservit.
// Cheia este identificatorul din adresă. „district” este denumirea din config/moldova.php, folosită și la calculul transportului.
// Bender și regiunea transnistreană nu au pagină: livrarea acolo nu este confirmată.
$r = fn (string $district, string $ru, array $towns, array $townsRu, ?string $label = null, ?string $labelRu = null) => compact('district', 'ru', 'towns', 'townsRu', 'label', 'labelRu');

return [
    'regions' => [
        'chisinau' => $r('Chișinău', 'Кишинёв', ['Chișinău', 'Durlești', 'Codru', 'Cricova', 'Sîngera', 'Vatra', 'Vadul lui Vodă'], ['Кишинёв', 'Дурлешты', 'Кодру', 'Крикова', 'Сынжера', 'Ватра', 'Вадул-луй-Водэ'], 'municipiul Chișinău', 'муниципий Кишинёв'),
        'balti' => $r('Bălți', 'Бельцы', ['Bălți'], ['Бельцы'], 'municipiul Bălți', 'муниципий Бельцы'),
        'anenii-noi' => $r('Anenii Noi', 'Анений-Ной', ['Anenii Noi'], ['Анений-Ной']),
        'basarabeasca' => $r('Basarabeasca', 'Бессарабка', ['Basarabeasca'], ['Бессарабка']),
        'briceni' => $r('Briceni', 'Бричаны', ['Briceni', 'Lipcani'], ['Бричаны', 'Липканы']),
        'cahul' => $r('Cahul', 'Кагул', ['Cahul'], ['Кагул']),
        'cantemir' => $r('Cantemir', 'Кантемир', ['Cantemir'], ['Кантемир']),
        'calarasi' => $r('Călărași', 'Калараш', ['Călărași'], ['Калараш']),
        'causeni' => $r('Căușeni', 'Каушаны', ['Căușeni', 'Căinari'], ['Каушаны', 'Кайнары']),
        'cimislia' => $r('Cimișlia', 'Чимишлия', ['Cimișlia'], ['Чимишлия']),
        'criuleni' => $r('Criuleni', 'Криуляны', ['Criuleni'], ['Криуляны']),
        'donduseni' => $r('Dondușeni', 'Дондюшаны', ['Dondușeni'], ['Дондюшаны']),
        'drochia' => $r('Drochia', 'Дрокия', ['Drochia'], ['Дрокия']),
        'dubasari' => $r('Dubăsari', 'Дубоссары', ['Cocieri'], ['Кочиеры']),
        'edinet' => $r('Edineț', 'Единцы', ['Edineț', 'Cupcini'], ['Единцы', 'Купчинь']),
        'falesti' => $r('Fălești', 'Фалешты', ['Fălești'], ['Фалешты']),
        'floresti' => $r('Florești', 'Флорешты', ['Florești', 'Ghindești', 'Mărculești'], ['Флорешты', 'Гиндешты', 'Маркулешты']),
        'glodeni' => $r('Glodeni', 'Глодяны', ['Glodeni'], ['Глодяны']),
        'hincesti' => $r('Hîncești', 'Хынчешты', ['Hîncești'], ['Хынчешты']),
        'ialoveni' => $r('Ialoveni', 'Яловены', ['Ialoveni'], ['Яловены']),
        'leova' => $r('Leova', 'Леова', ['Leova', 'Iargara'], ['Леова', 'Яргара']),
        'nisporeni' => $r('Nisporeni', 'Ниспорены', ['Nisporeni'], ['Ниспорены']),
        'ocnita' => $r('Ocnița', 'Окница', ['Ocnița', 'Otaci', 'Frunză'], ['Окница', 'Отачь', 'Фрунзэ']),
        'orhei' => $r('Orhei', 'Оргеев', ['Orhei'], ['Оргеев']),
        'rezina' => $r('Rezina', 'Резина', ['Rezina'], ['Резина']),
        'riscani' => $r('Rîșcani', 'Рышканы', ['Rîșcani', 'Costești'], ['Рышканы', 'Костешты']),
        'singerei' => $r('Sîngerei', 'Сынжерей', ['Sîngerei', 'Biruința'], ['Сынжерей', 'Бируинца']),
        'soroca' => $r('Soroca', 'Сороки', ['Soroca'], ['Сороки']),
        'straseni' => $r('Strășeni', 'Страшены', ['Strășeni', 'Bucovăț'], ['Страшены', 'Буковэц']),
        'soldanesti' => $r('Șoldănești', 'Шолданешты', ['Șoldănești'], ['Шолданешты']),
        'stefan-voda' => $r('Ștefan Vodă', 'Штефан-Водэ', ['Ștefan Vodă'], ['Штефан-Водэ']),
        'taraclia' => $r('Taraclia', 'Тараклия', ['Taraclia', 'Tvardița'], ['Тараклия', 'Твардица']),
        'telenesti' => $r('Telenești', 'Теленешты', ['Telenești'], ['Теленешты']),
        'ungheni' => $r('Ungheni', 'Унгены', ['Ungheni', 'Cornești'], ['Унгены', 'Корнешты']),
        'gagauzia' => $r('UTA Găgăuzia', 'Гагаузия', ['Comrat', 'Ceadîr-Lunga', 'Vulcănești'], ['Комрат', 'Чадыр-Лунга', 'Вулканешты'], 'UTA Găgăuzia', 'АТО Гагаузия'),
    ],
];
