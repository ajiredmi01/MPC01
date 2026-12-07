<?php
# variables

// Array nama depan dan nama belakang
$firstNames = [
"John", "Jane", "Michael", "Emily", "David", "Sarah", "James", "Laura", "Robert", "Lisa", "William", "Emma", "Thomas", "Anna", "Charles", "Mary", "Christopher", "Jennifer", "Daniel", "Patricia", "Matthew", "Linda", "Andrew", "Barbara", "Steven", "Nancy", "Mark", "Karen", "Paul", "Susan", "Richard", "Elizabeth", "Joseph", "Margaret", "Donald", "Ruth", "George", "Dorothy", "Edward", "Betty", "Brian", "Helen", "Ronald", "Deborah", "Kenneth", "Carol", "Jason", "Diane", "Jeffrey", "Cynthia", "Timothy", "Michelle", "Kevin", "Amy", "Eric", "Rebecca", "Jonathan", "Sharon", "Stephen", "Kathleen"
];

$lastNames = [
"Smith", "Johnson", "Williams", "Brown", "Jones", "Garcia", "Miller", "Davis", "Rodriguez", "Martinez", "Hernandez", "Lopez", "Gonzalez", "Wilson", "Anderson", "Thomas", "Taylor", "Moore", "Jackson", "Martin", "Lee", "Perez", "Thompson", "White", "Harris", "Sanchez", "Clark", "Ramirez", "Lewis", "Robinson", "Walker", "Young", "Allen", "King", "Wright", "Scott", "Torres", "Nguyen", "Hill", "Flores", "Green", "Adams", "Nelson", "Baker", "Hall", "Rivera", "Campbell", "Mitchell", "Carter", "Roberts"
];

$positions = [
"Software Engineer", "Marketing Manager", "Financial Analyst", "Graphic Designer", "Data Scientist", "Project Manager", "Sales Representative", "HR Specialist", "Accountant", "Customer Support Lead", "Product Owner", "DevOps Engineer", "Content Writer", "UX Designer", "Operations Manager", "Business Analyst", "Teacher", "Nurse", "Architect", "Lawyer"
];

$companies = [
"TechNova Solutions", "Global Dynamics Inc.", "Vertex Systems", "Apex Digital", "Nexus Group", "Stratum Partners", "Quantum Labs", "BlueWave Media", "Summit Consulting", "Horizon Enterprises", "Crestview Analytics", "Pinnacle Systems", "Evergreen Tech", "Silverline Corp", "NorthStar Ventures"
];

$cities = [
"Jakarta", "Bandung", "Surabaya", "Yogyakarta", "Medan", "Semarang", "Makassar", "Palembang", "Denpasar", "Batam", "Bogor", "Malang", "Samarinda", "Manado", "Padang"
];

$hobbies = [
"membaca buku", "bersepeda", "memasak", "berkebun", "mendaki gunung", "fotografi", "bermain musik", "yoga", "menonton film", "bermain game", "menulis blog", "berlari pagi"
];

function generateProfile() {
	global $action, $firstNames, $lastNames, $positions, $companies, $cities, $hobbies;
    $first = $firstNames[array_rand($firstNames)];
    $last = $lastNames[array_rand($lastNames)];
    $name = "$first $last";

    $position = $positions[array_rand($positions)];
    $company = $companies[array_rand($companies)];
    $city = $cities[array_rand($cities)];
    $hobby = $hobbies[array_rand($hobbies)];

    $templates = ["$name adalah seorang $position di $company, berbasis di $city. Ia menikmati $hobby di waktu luang.", "$name bekerja sebagai $position untuk $company di $city. Hobi utamanya adalah $hobby.", "Sebagai $position di $company ($city), $name aktif dalam $hobby setiap akhir pekan.", "$name, $position berpengalaman di $company, tinggal di $city dan gemar $hobby.", "$name menjabat sebagai $position di $company. Berdomisili di $city, ia sering $hobby untuk relaksasi."];

    $description = $templates[array_rand($templates)];
    return compact('name', 'description');
}