<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Анализ ФИО</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 900px;
            margin: 20px auto;
            padding: 0 20px;
            background-color: #f9f9f9;
        }
        h1 {
            text-align: center;
            color: #2c3e50;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }
        .section {
            background-color: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .section h2 {
            margin-top: 0;
            color: #2980b9;
            font-size: 1.2em;
        }
        .result {
            white-space: pre-line;
            background-color: #f0f8ff;
            padding: 10px;
            border-left: 4px solid #3498db;
            font-family: monospace;
            font-size: 0.95em;
        }
        .error {
            color: #c0392b;
            font-weight: bold;
        }
        .heart {
            color: #e74c3c;
            font-size: 1.1em;
        }
        .percent {
            font-weight: bold;
            color: #27ae60;
        }
    </style>
</head>
<body>
    <h1>Анализ персональных данных</h1>

    <?php
    // Исходный массив примеров
    $example_persons_array = [
        ['fullname' => 'Иванов Иван Иванович', 'job' => 'tester'],
        ['fullname' => 'Степанова Наталья Степановна', 'job' => 'frontend-developer'],
        ['fullname' => 'Пащенко Владимир Александрович', 'job' => 'analyst'],
        ['fullname' => 'Громов Александр Иванович', 'job' => 'fullstack-developer'],
        ['fullname' => 'Славин Семён Сергеевич', 'job' => 'analyst'],
        ['fullname' => 'Цой Владимир Антонович', 'job' => 'frontend-developer'],
        ['fullname' => 'Быстрая Юлия Сергеевна', 'job' => 'PR-manager'],
        ['fullname' => 'Шматко Антонина Сергеевна', 'job' => 'HR-manager'],
        ['fullname' => 'аль-Хорезми Мухаммад ибн-Муса', 'job' => 'analyst'],
        ['fullname' => 'Бардо Жаклин Фёдоровна', 'job' => 'android-developer'],
        ['fullname' => 'Шварцнегер Арнольд Густавович', 'job' => 'babysitter'],
    ];

    // 1. Собирает ФИО из трёх частей
    function getFullnameFromParts($surname, $name, $patronymic) {
        return trim("$surname $name $patronymic");
    }

    // 2. Разбивает ФИО на части
    function getPartsFromFullname($fullname) {
        $parts = explode(' ', trim($fullname));
        if (count($parts) !== 3) {
            return [];
        }
        return [
            'surname' => $parts[0],
            'name' => $parts[1],
            'patronymic' => $parts[2]
        ];
    }

    // 3. Сокращает ФИО: «Иванов Иван Иванович» → «Иван И.»
    function getShortName($fullname) {
        $parts = getPartsFromFullname($fullname);
        if (empty($parts)) {
            return '';
        }
        $surnameInitial = (strlen($parts['surname']) >= 2)
            ? substr($parts['surname'], 0, 2) . '.'
            : $parts['surname'] . '.';
        return "{$parts['name']} $surnameInitial";
    }

    // 4. Определяет пол по ФИО (без mbstring)
    function getGenderFromName($fullname) {
        $parts = getPartsFromFullname($fullname);
        if (empty($parts)) {
            return 0;
        }

        $genderScore = 0;

        if (substr($parts['patronymic'], -6) === 'вна') { $genderScore--; }
        if (substr($parts['name'], -2) === 'а') { $genderScore--; }
        if (substr($parts['surname'], -4) === 'ва') { $genderScore--; }


        if (substr($parts['patronymic'], -4) === 'ич') { $genderScore++; }
        if (in_array(substr($parts['name'], -2), ['й', 'н'])) { $genderScore++; }
        if (substr($parts['surname'], -2) === 'в') { $genderScore++; }

        return $genderScore > 0 ? 1 : ($genderScore < 0 ? -1 : 0);
    }

    // 5. Возвращает описание гендерного состава аудитории
    function getGenderDescription($persons) {
        $total = count($persons);
        if ($total === 0) {
            return "Мужчины - 0.0%\nЖенщины - 0.0%\nНе удалось определить - 100.0%";
        }

        $males = 0; $females = 0; $unknown = 0;
        foreach ($persons as $person) {
            $gender = getGenderFromName($person['fullname']);
            if ($gender === 1) { $males++; }
            elseif ($gender === -1) { $females++; }
            else { $unknown++; }
        }

        $percentMales = round($males / $total * 100, 1);
        $percentFemales = round($females / $total * 100, 1);
        $percentUnknown = round($unknown / $total * 100, 1);

        return "Мужчины - {$percentMales}%\nЖенщины - {$percentFemales}%\nНе удалось определить - {$percentUnknown}%";
    }

    // 6. Подбирает идеальную пару
    function getPerfectPartner($surname, $name, $patronymic, $persons) {
        $surname = myUcfirst($surname);
        $name = myUcfirst($name);
        $patronymic = myUcfirst($patronymic);


        $fullname = getFullnameFromParts($surname, $name, $patronymic);
        $myGender = getGenderFromName($fullname);

        if ($myGender === 0) {
            return "<span class='error'>Не удалось определить пол для {$fullname}. Подбор пары невозможен.</span>";
        }

        $oppositeGender = $myGender * -1;
        $candidates = array_filter($persons, function ($person) use ($oppositeGender) {
            return getGenderFromName($person['fullname']) === $oppositeGender;
        });

        if (empty($candidates)) {
            return "<span class='error'>Не найдено кандидатов противоположного пола для {$fullname}.</span>";
        }

        $candidate = $candidates[array_rand($candidates)];
        $candidateShort = getShortName($candidate['fullname']);
        $compatibility = round(50 + mt_rand(0, 5000) / 100, 2);
        $myShort = getShortName($fullname);

        return "<strong>{$myShort}</strong> + <strong>{$candidateShort}</strong> = ♡ Идеально на <span class='percent'>{$compatibility}%</span> ♡";

    }

// Вспомогательная функция: эмуляция mb_convert_case для первой буквы
function myUcfirst($str) {
    if ($str === '') return '';
    
    // Берём первые 2 символа (на случай кириллицы)
    $firstChar = substr($str, 0, 2);
    // Остаток строки
    $rest = substr($str, 2);
    
    // Преобразуем первые 2 символа в верхний регистр
    return strtoupper($firstChar) . $rest;
}

// --- Примеры вызовов функций и вывод результатов ---

echo "<h2>1. Сборка ФИО из частей</h2>";
echo "<pre>" . htmlspecialchars(getFullnameFromParts('Иванов', 'Иван', 'Иванович')) . "</pre>";


echo "<h2>2. Разбор ФИО на части</h2>";
$parts = getPartsFromFullname('Иванов Иван Иванович');
if ($parts) {
    echo '<div class="result">';
    echo '<strong>ФИО:</strong> ';
    echo htmlspecialchars($parts['surname']) . ' ';
    echo htmlspecialchars($parts['name']) . ' ';
    echo htmlspecialchars($parts['patronymic']);
    echo '</div>';
} else {
    echo '<p class="error">Не удалось разобрать ФИО.</p>';
}



echo "<h2>3. Сокращение ФИО</h2>";
echo "<pre>" . htmlspecialchars(getShortName('Иванов Иван Иванович')) . "</pre>";


echo "<h2>4. Определение пола по ФИО</h2>";
echo "<pre>Иванов Иван Иванович: " . (getGenderFromName('Иванов Иван Иванович') === 1 ? 'мужчина' : (getGenderFromName('Иванов Иван Иванович') === -1 ? 'женщина' : 'не определено')) . "</pre>";
echo "<pre>Степанова Наталья Степановна: " . (getGenderFromName('Степанова Наталья Степановна') === 1 ? 'мужчина' : (getGenderFromName('Степанова Наталья Степановна') === -1 ? 'женщина' : 'не определено')) . "</pre>";

echo "<h2>5. Гендерный состав аудитории</h2>";
echo "<pre>" . getGenderDescription($example_persons_array) . "</pre>";


echo "<h2>6. Подбор идеальной пары</h2>";
echo getPerfectPartner('Иванов', 'Иван', 'Иванович', $example_persons_array);
echo "<br>";
echo getPerfectPartner('Степанова', 'Наталья', 'Степановна', $example_persons_array);


?>
</body>
</html>