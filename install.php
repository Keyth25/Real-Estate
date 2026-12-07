<?php
/**
 * threestack — Database installer & seeder.
 * Run once:  php install.php   (or visit /install.php in the browser)
 * Idempotent: drops and recreates the database.
 */
$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$dbName = getenv('DB_NAME') ?: 'aurea_estates';

$isCli = (php_sapi_name() === 'cli');
$lockFile = __DIR__ . '/database/installed.lock';
$force = $isCli ? in_array('--force', $argv ?? []) : (($_GET['force'] ?? '') === '1');
if (file_exists($lockFile) && !$force) {
    $m = 'Already installed (database/installed.lock exists). '
       . ($isCli ? 'Run with --force to reinstall (this WIPES all data).'
                 : 'Add ?force=1 to the URL to reinstall — this WIPES all data.');
    if ($isCli) { fwrite(STDERR, $m . "\n"); exit(1); }
    exit('<pre style="font:14px monospace;padding:30px">' . $m . '</pre>');
}
function out($m){ global $isCli; echo $isCli ? $m."\n" : $m."<br>"; @flush(); }
if(!$isCli) echo '<pre style="font:13px monospace;padding:20px">';

try {
    $pdo = new PDO("mysql:host=$dbHost;port=$dbPort;charset=utf8mb4", $dbUser, $dbPass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    out("[+] Connected to MySQL");
    $pdo->exec("DROP DATABASE IF EXISTS `$dbName`");
    $pdo->exec("CREATE DATABASE `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbName`");
    out("[+] Database `$dbName` created");

    $schema = file_get_contents(__DIR__.'/database/schema.sql');
    $pdo->exec($schema);
    out("[+] Schema imported");

    /* ---------------- Roles ---------------- */
    $pdo->exec("INSERT INTO roles (name,label) VALUES ('admin','Administrator'),('salesperson','Salesperson'),('customer','Customer')");

    /* ---------------- Users ---------------- */
    $hash = fn($p)=>password_hash($p,PASSWORD_DEFAULT);
    $u = $pdo->prepare("INSERT INTO users (role_id,name,email,password,phone,status) VALUES (?,?,?,?,?,'active')");
    $u->execute([1,'System Administrator','admin@threestack.com',$hash('admin123'),'+63 917 000 0001']);
    $agentUsers = [
        ['Maria Clara Santos','maria.santos@threestack.com','+63 917 123 4501'],
        ['Miguel Angelo Reyes','miguel.reyes@threestack.com','+63 917 123 4502'],
        ['Angela Denise Cruz','angela.cruz@threestack.com','+63 917 123 4503'],
        ['Rafael Jose Mendoza','rafael.mendoza@threestack.com','+63 917 123 4504'],
        ['Sophia Isabelle Lim','sophia.lim@threestack.com','+63 917 123 4505'],
        ['Gabriel Antonio Torres','gabriel.torres@threestack.com','+63 917 123 4506'],
    ];
    foreach($agentUsers as $a) $u->execute([2,$a[0],$a[1],$hash('agent123'),$a[2]]);
    out("[+] Users created (admin@threestack.com / admin123, agent accounts / agent123)");

    /* ---------------- Salespersons ---------------- */
    $sp = $pdo->prepare("INSERT INTO salespersons (user_id,name,title,bio,email,phone,photo,specialization,experience_years,facebook,instagram,linkedin,twitter,featured) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $agents = [
        [2,'Maria Clara Santos','Senior Property Consultant','Maria Clara has spent over a decade matching discerning clients with the finest residences in Metro Manila. Her deep knowledge of Makati and BGC luxury developments, paired with discreet, white-glove service, has made her one of the most trusted names in premium real estate.','maria.santos@threestack.com','+63 917 123 4501','uploads/agents/agent-2.jpg','Luxury Condominiums, Penthouses, Makati CBD',12,'https://facebook.com','https://instagram.com','https://linkedin.com','https://twitter.com',1],
        [3,'Miguel Angelo Reyes','Luxury Homes Specialist','Miguel specializes in exclusive gated-community estates across Ayala Alabang, Forbes Park and Tagaytay. Known for his meticulous attention to detail, he guides families through every step of acquiring legacy properties.','miguel.reyes@threestack.com','+63 917 123 4502','uploads/agents/agent-1.jpg','Luxury Houses, Gated Estates, Vacation Homes',9,'https://facebook.com','https://instagram.com','https://linkedin.com',null,1],
        [4,'Angela Denise Cruz','Real Estate Investment Advisor','Angela combines real estate brokerage with a background in finance, helping investors build high-performing property portfolios. She advises on pre-selling luxury units, rental yields and long-term capital appreciation.','angela.cruz@threestack.com','+63 917 123 4503','uploads/agents/agent-3.jpg','Investment Properties, Pre-Selling, Portfolio Advisory',7,'https://facebook.com',null,'https://linkedin.com',null,1],
        [5,'Rafael Jose Mendoza','Senior Real Estate Broker','A licensed broker with fifteen years in the industry, Rafael has closed some of the most significant residential transactions in the south metro. Clients value his straight-talking negotiation style and encyclopedic market knowledge.','rafael.mendoza@threestack.com','+63 917 123 4504','uploads/agents/agent-4.jpg','Residential Estates, Land Acquisition, Negotiation',15,'https://facebook.com','https://instagram.com','https://linkedin.com',null,0],
        [6,'Sophia Isabelle Lim','Property Consultant','Sophia focuses on premium condominiums and waterfront residences around Manila Bay and Cebu. Her warm, patient approach makes first-time luxury buyers feel completely at ease.','sophia.lim@threestack.com','+63 917 123 4505','uploads/agents/agent-6.jpg','Waterfront Residences, Cebu Properties, Condominiums',5,null,'https://instagram.com','https://linkedin.com',null,0],
        [7,'Gabriel Antonio Torres','Property Consultant','Gabriel serves the growing luxury market of Ortigas and Quezon City, specializing in modern townhouses and smart homes for young executives and growing families.','gabriel.torres@threestack.com','+63 917 123 4506','uploads/agents/agent-5.jpg','Townhouses, Smart Homes, Ortigas & QC',4,null,null,'https://linkedin.com',null,0],
    ];
    foreach($agents as $a) $sp->execute($a);
    out("[+] 6 salespersons created");

    /* ---------------- Amenities ---------------- */
    $amenityList = [
        'Swimming Pool','Private Garden','Garage Parking','24/7 Security','Fitness Gym',
        'Balcony / Terrace','Smart Home System','Clubhouse Access','Private Elevator','Ocean View',
        'City Skyline View','Pet Friendly','Fully Furnished','Maid\'s Quarters','Home Theater',
        'Wine Cellar','Outdoor Kitchen','Backup Generator','CCTV System','Landscaped Grounds'
    ];
    $am = $pdo->prepare("INSERT INTO amenities (name) VALUES (?)");
    foreach($amenityList as $a) $am->execute([$a]);
    out("[+] Amenities created");

    /* ---------------- Properties ---------------- */
    // [name, slug, address, city, price, type, status, br, ba, floor, lot, desc, features, video, sp, featured, imgs[], amenityIds[]]
    $props = [
        ['The Aurora Penthouse','aurora-penthouse','38th Floor, Aurora Tower, 26th Street, Bonifacio Global City','Taguig',85000000,'Penthouse','Available',4,5,380, null,
         'Crowning the 38th floor of Aurora Tower, this penthouse commands sweeping 270-degree views of the Manila skyline, Laguna de Bay and the distant mountains of Rizal. Floor-to-ceiling glass walls dissolve the boundary between interior and horizon, while a private elevator lobby opens directly into a grand salon with 4.2-meter ceilings.\n\nThe residence offers four generously proportioned bedroom suites, a chef\'s kitchen fitted with Gaggenau appliances, a temperature-controlled wine display and a wraparound terrace with outdoor lounge — a rare trophy asset in the heart of Bonifacio Global City.',
         'Private elevator lobby|Wraparound viewing terrace|4.2m ceiling height|Gaggenau chef\'s kitchen|Smart home automation|Four en-suite bedrooms','https://www.youtube.com/watch?v=dQw4w9WgXcQ',1,1,
         ['prop-01.jpg','int-01.jpg','int-02.jpg','int-09.jpg'],[2,6,7,9,11,12,15,16,19]],
        ['Villa Serena','villa-serena','Lot 12, Acacia Drive, Ayala Alabang Village','Muntinlupa',62000000,'House','Available',5,6,520,950,
         'Set behind the guarded gates of Ayala Alabang, Villa Serena is a modern tropical estate arranged around a courtyard of mature acacia trees. A double-height living pavilion flows into landscaped gardens and a 20-meter lap pool, creating a private resort atmosphere minutes from the village clubhouse.\n\nFive bedroom suites, a detached guest house, staff quarters for four, and a six-car garage complete this family compound on nearly a thousand square meters of prime land.',
         'Courtyard tropical design|Detached guest house|20-meter lap pool|6-car garage|Solar-ready roof deck|Staff quarters for 4',null,2,1,
         ['prop-02.jpg','int-03.jpg','int-04.jpg','int-13.jpg'],[1,2,3,4,7,14,20]],
        ['The Grove Estate','the-grove-estate','McKinley Road, Forbes Park','Makati',180000000,'Estate','Available',6,7,1100,2400,
         'One of Forbes Park\'s most distinguished addresses, The Grove Estate sits on 2,400 square meters of manicured grounds shaded by century-old acacias. The stately residence blends classic Filipino-Spanish architectural cues with contemporary luxury — capiz-inspired screens, wide verandas and galleries of natural light.\n\nInside: a formal reception hall, private library, home theater, wine cellar for 800 bottles, gymnasium and a 25-meter pool bordered by frangipani. A separate pavilion hosts staff quarters and a catering kitchen for grand-scale entertaining.',
         'Forbes Park address|2,400 sqm grounds|25-meter pool|800-bottle wine cellar|Private library|Home theater pavilion',null,4,1,
         ['prop-03.jpg','prop-15.jpg','int-05.jpg','int-14.jpg'],[1,2,3,4,8,15,16,18,20]],
        ['Marina Bay Residences 1201','marina-bay-1201','Unit 1201, Tower B, Marina Bay Residences, Seaside Boulevard','Pasay',28000000,'Condominium','Available',3,3,145,null,
         'Perched on the 12th floor of Marina Bay Residences, this corner unit frames a cinematic panorama of Manila Bay\'s famous sunsets. The open-plan living area extends to a wide balcony made for evening entertaining, while three bedrooms provide tranquil retreats above the city.\n\nResidents enjoy resort-grade amenities: an infinity pool facing the bay, a fully equipped fitness center, function rooms and direct access to the waterfront promenade.',
         'Corner bay-view unit|Sunset-facing balcony|Infinity pool access|3 parking slots|Direct promenade access',null,5,1,
         ['condo-01.jpg','int-06.jpg','int-08.jpg'],[1,4,5,6,10,11,13,19]],
        ['Skyline Loft','skyline-loft','Unit 2305, The Exchange Tower, Ortigas Center','Pasig',15500000,'Loft','Available',2,2,98,null,
         'A double-volume loft in the heart of Ortigas Center, Skyline Loft pairs industrial-chic character — polished concrete, blackened steel and glass — with five-star building amenities. The mezzanine master suite floats above a 5.8-meter living space flooded with northern light.\n\nSteps from corporate towers, malls and the metro rail, it is an ideal executive residence or high-yield investment property.',
         '5.8m double-volume living|Mezzanine master suite|Industrial-chic finishes|1 parking slot|Fiber-ready smart unit',null,6,0,
         ['condo-03.jpg','int-07.jpg','int-11.jpg'],[4,5,6,7,11,12,19]],
        ['Casa Del Mar','casa-del-mar','Punta Engaño Road, Mactan Island','Lapu-Lapu, Cebu',45000000,'Beach House','Available',4,4,420,680,
         'A private beachfront sanctuary on the prized shores of Mactan, Casa Del Mar opens directly onto powder-white sand and a protected marine sanctuary. Native hardwood, coral stone and floor-to-ceiling glass give the villa a warm, barefoot-luxury character.\n\nFour ocean-facing suites, an infinity-edge pool merging with the horizon, an outdoor kitchen and a private jetty for island-hopping yachts make this the definitive Cebu retreat.',
         'Absolute beachfront|Private jetty|Infinity-edge pool|Outdoor kitchen & bar|4 ocean-facing suites',null,5,1,
         ['beach-01.jpg','beach-02.jpg','pool-01.jpg','int-10.jpg'],[1,2,4,6,10,17,18,20]],
        ['The Manors at Corinthian','manors-corinthian','Unit 8, Corinthian Gardens, White Plains Avenue','Quezon City',22000000,'Townhouse','Available',3,3,260,180,
         'Within the secure enclave of Corinthian Gardens, this renovated three-storey manor pairs the ease of townhouse living with the finish of a luxury residence. A skylit central stair connects the ground-floor guest suite and family den, the formal living and dining level, and the private bedroom floor above.\n\nResidents enjoy the village clubhouse, tennis courts and one of Quezon City\'s greenest, most walkable gated communities.',
         'Gated village security|Skylit 3-storey layout|Renovated 2023|2-car garage|Clubhouse & tennis access',null,6,0,
         ['prop-05.jpg','int-08.jpg','int-12.jpg'],[3,4,6,7,8,13,19]],
        ['Emerald Ridge Villa','emerald-ridge-villa','Tagaytay Ridge, Barangay Iruhin','Tagaytay',38000000,'House','Available',4,5,380,520,
         'Atop Tagaytay\'s cool ridge, Emerald Ridge Villa frames the drama of Taal Volcano and Lake through walls of glass. Designed for weekend escapes, the home wraps around a heated plunge pool and a cantilevered deck that seems to float above the caldera.\n\nInteriors in warm oak and volcanic stone include a gourmet kitchen, four suites with heated floors, a game room and a viewing deck engineered for the area\'s famous misty evenings.',
         'Taal Volcano views|Heated plunge pool|Heated bathroom floors|Cantilevered deck|Game room',null,2,1,
         ['prop-08.jpg','int-03.jpg','int-16.jpg'],[1,2,3,4,7,10,18,20]],
        ['One Central Suite','one-central-suite','Unit 3102, One Central, Salcedo Village','Makati',12000000,'Condominium','Available',1,1,52,null,
         'A crisp, design-led one-bedroom suite on the 31st floor of One Central, overlooking the tree-lined streets of Salcedo Village. Custom millwork, a marble-clad bathroom and an integrated home office make intelligent use of every square meter.\n\nAn ideal pied-à-terre or executive lease asset in Makati\'s most walkable neighborhood — a block from Salcedo Park and the weekend market.',
         'Fully furnished turnkey|Marble-clad bath|Integrated home office|1 parking slot|Salcedo Park views',null,1,0,
         ['int-09.jpg','int-12.jpg','condo-02.jpg'],[4,5,7,11,12,13,19]],
        ['Hacienda Verde','hacienda-verde','Kilometer 72, Barangay Balite','Batangas',55000000,'Estate','Reserved',5,4,650,12000,
         'A working 1.2-hectare estate in the cool Batangas highlands, Hacienda Verde offers the rare combination of productive land and resort-caliber living. The main hacienda house — five suites under a sweeping nipa-and-steel roof — overlooks paddocks, a mango orchard and a spring-fed pool.\n\nOutbuildings include a guest casita, stables for six horses, staff housing and a modern barn. Sustainably off-grid capable with solar arrays and deep-well irrigation.',
         '1.2-hectare estate|Six-horse stables|Solar off-grid capable|Guest casita|Mango orchard & spring pool',null,4,0,
         ['prop-06.jpg','prop-16.jpg','int-14.jpg'],[1,2,4,17,18,20]],
        ['The Ivory Residence','ivory-residence','Lot 7, Champaca Street, Ayala Alabang Village','Muntinlupa',48000000,'House','Available',4,5,460,610,
         'A study in light and restraint, The Ivory Residence layers white stone, warm teak and double-height glass along a tranquil Alabang street. The ground floor gathers the formal living room, a show kitchen and a family den that all open to the pool terrace.\n\nUpstairs, four suites including a hotel-style primary suite with dressing room and spa bath. A roof deck crowns the home with sunset views across the village canopy.',
         'Double-height glass living|Show + service kitchens|Spa bath primary suite|Sunset roof deck|Pool terrace',null,3,1,
         ['prop-09.jpg','int-05.jpg','int-15.jpg'],[1,2,3,4,6,7,13,19]],
        ['Luxe Terraces Penthouse','luxe-terraces-penthouse','Penthouse, Luxe Terraces Tower, Cebu IT Park','Cebu City',35000000,'Penthouse','Available',3,4,240,null,
         'Cebu\'s most coveted penthouse address, Luxe Terraces crowns the IT Park skyline with 240 square meters of single-level luxury. A private pool terrace, outdoor dining pavilion and 270-degree views from the Mactan channel to the city mountains define the space.\n\nThree suites, a private elevator lobby, designer kitchen and dedicated parking for four complete the offering.',
         'Private pool terrace|Private elevator lobby|270° panoramic views|4 parking slots|Outdoor dining pavilion',null,5,0,
         ['prop-04.jpg','int-07.jpg','pool-01.jpg'],[1,4,5,9,10,11,12,19]],
        ['Mango Grove Residence','mango-grove-residence','Lot 22, Mango Avenue, Guadalupe','Cebu City',18500000,'House','Sold',4,3,310,400,
         'A gracious family residence beneath a canopy of old mango trees in central Cebu. Sold in 2024 after multiple offers, Mango Grove Residence exemplifies the enduring demand for character homes with generous gardens close to the city.',
         'Heritage mango trees|Wraparound garden|Family-friendly layout|3-car garage',null,2,0,
         ['prop-07.jpg','int-10.jpg'],[2,3,4,6,13,18,20]],
        ['The Citadel Suite','citadel-suite','Unit 1708, The Citadel, Ayala Avenue','Makati',19500000,'Condominium','Reserved',2,2,88,null,
         'A sharp two-bedroom suite on Ayala Avenue itself — the country\'s premier corporate address. Currently reserved, the unit showcases floor-to-ceiling glazing over the Makati skyline and access to the tower\'s hotel-grade amenity floor.',
         'Ayala Avenue address|Hotel-grade amenities|Floor-to-ceiling glazing|2 parking slots',null,1,0,
         ['condo-04.jpg','int-11.jpg','int-16.jpg'],[4,5,6,7,11,12,19]],
    ];

    $insProp = $pdo->prepare("INSERT INTO properties (name,slug,address,city,price,type,status,bedrooms,bathrooms,floor_area,lot_area,description,features,video_url,salesperson_id,featured,published,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,?)");
    $insImg  = $pdo->prepare("INSERT INTO property_images (property_id,image_path,is_primary,sort_order) VALUES (?,?,?,?)");
    $insPA   = $pdo->prepare("INSERT IGNORE INTO property_amenities (property_id,amenity_id) VALUES (?,?)");
    $pid=0;
    foreach($props as $i=>$p){
        $daysAgo = (count($props)-$i)*3;
        $insProp->execute([$p[0],$p[1],$p[2],$p[3],$p[4],$p[5],$p[6],$p[7],$p[8],$p[9],$p[10],$p[11],$p[12],$p[13],$p[14],$p[15],date('Y-m-d H:i:s',strtotime("-$daysAgo days"))]);
        $pid = $pdo->lastInsertId();
        $ord=0;
        foreach($p[16] as $img){ $insImg->execute([$pid,'uploads/properties/'.str_replace('.jpg','',$img).'.jpg',$ord===0?1:0,$ord]); $ord++; }
        foreach($p[17] as $aid) $insPA->execute([$pid,$aid]);
    }
    out("[+] ".count($props)." properties created with images & amenities");

    /* ---------------- Testimonials ---------------- */
    $tst = $pdo->prepare("INSERT INTO testimonials (name,role,message,rating,sort_order) VALUES (?,?,?,?,?)");
    $tsts = [
        ['Isabelle & Fernando Villanueva','Homeowners, Ayala Alabang','From our first viewing to the final signature, the threestack team handled everything with remarkable discretion and care. Miguel found us an off-market estate we had dreamed about for years — and negotiated terms we never thought possible.',5,1],
        ['Jonathan Ong','Investor, BGC','I have acquired four investment units through threestack. Their data-driven advice on rental yields and appreciation has consistently outperformed my expectations. Angela is simply the best in the business.',5,2],
        ['Dr. Catherine Lim','Penthouse Buyer, Cebu','Moving back from abroad, I needed a team I could trust remotely. threestack managed virtual viewings, due diligence and closing flawlessly. My penthouse exceeded every expectation.',5,3],
        ['Ricardo & Liza Dominguez','Sellers, Forbes Park','They sold our family estate at a record price for the street — quietly, elegantly, and with zero disruption to our lives. True professionals from valuation to turnover.',5,4],
        ['Atty. Marcus Sy','First-time Luxury Buyer, Ortigas','As a first-time buyer in this market I had endless questions. The team was patient, transparent and always a step ahead. The viewing process alone was an experience in itself.',4,5],
    ];
    foreach($tsts as $t) $tst->execute($t);
    out("[+] Testimonials created");

    /* ---------------- Buying Guides ---------------- */
    $bg = $pdo->prepare("INSERT INTO buying_guides (title,slug,icon,excerpt,content,sort_order) VALUES (?,?,?,?,?,?)");
    $guides = [
        ['Introduction to Buying Property','intro-buying','home','Everything begins with understanding the journey ahead.',
         "Purchasing a premium property is one of the most significant financial decisions you will make. Whether it is a family estate, a city pied-à-terre or a long-term investment, the process rewards preparation.\n\nThis guide walks you through each stage of buying luxury real estate in the Philippines — from defining your brief and setting a budget, through viewings and negotiation, to documentation, reservation and final transfer of ownership.\n\nAt threestack, a dedicated consultant accompanies you through every step, coordinating lawyers, banks and developers so you can focus on choosing the right home."],
        ['Understanding Property Types','property-types','building','Houses, condominiums, estates and more — know what fits your life.',
         "Philippine luxury real estate spans several distinct property types:\n\nHOUSE & LOT — Detached residences on titled land, typically inside gated villages such as Ayala Alabang or Forbes Park. Offers maximum privacy, gardens and land appreciation.\n\nCONDOMINIUM — Units within high-rise developments with shared amenities. Best for lock-and-leave convenience, security and city views.\n\nPENTHOUSE — The crowning floors of premium towers: larger floor plates, private elevators and panoramic terraces.\n\nTOWNHOUSE — Multi-storey attached homes in secure enclaves, balancing space with lower maintenance.\n\nESTATE & LAND — Larger parcels for legacy homes, farms or development, offering the strongest long-term appreciation.\n\nYour consultant can help match the right type to your lifestyle, timeline and investment goals."],
        ['Choosing the Right Location','choosing-location','map','Location is the one feature you can never renovate.',
         "The golden rule of real estate holds especially true at the luxury end: location determines both quality of life and long-term value.\n\nConsider proximity to your workplace, children's schools, and family. Evaluate the neighborhood's trajectory — new infrastructure like subway lines and expressways historically lifts values significantly.\n\nPrime districts such as Makati CBD, Bonifacio Global City, and Ayala Alabang command premiums for good reason: security, exclusivity, and resilient demand. Emerging luxury markets like Cebu IT Park and Tagaytay ridge offer lifestyle value with strong growth upside.\n\nVisit at different times of day. Check traffic, noise, drainage and the general upkeep of surrounding properties — details that reveal how a neighborhood is truly managed."],
        ['Setting a Property Budget','setting-budget','calculator','A clear budget turns a dream into a defined search.',
         "Before viewing properties, establish a realistic all-in budget. Beyond the purchase price, account for:\n\n• Documentary stamp tax (1.5% of price)\n• Transfer tax (0.5–0.75%)\n• Registration fees and notarial costs\n• Agent commissions where applicable\n• Renovation, furnishing and moving costs\n• Association dues and real property tax going forward\n\nA common guideline is to reserve 5–8% above the purchase price for transaction costs. If financing, secure a pre-approved loan amount first — it strengthens your negotiating position considerably.\n\nUse our mortgage calculator to model monthly payments at different down payments and terms."],
        ['Understanding Down Payments','down-payments','wallet','How much you need upfront, and why it matters.',
         "In the Philippines, down payments typically range from 10% to 30% of the purchase price, with 20% being the conventional standard for bank financing.\n\nA larger down payment reduces your loan amount, monthly amortization and total interest paid. It can also improve the interest rate banks offer you.\n\nDevelopers of pre-selling properties often offer flexible down payment terms spread over the construction period — sometimes as low as 10% over 24–36 months with zero interest. Resale properties usually require the down payment to be settled in a shorter window before loan takeout.\n\nOur mortgage calculator lets you compare scenarios instantly to find the structure that best fits your cash flow."],
        ['Understanding Mortgage Financing','mortgage-financing','bank','Navigate loans, rates and terms with confidence.',
         "Most luxury purchases involve financing from major Philippine banks (BDO, BPI, Metrobank, Security Bank) or, for qualified buyers, international private banks.\n\nKey terms to understand:\n\nLOAN TERM — Typically 5 to 20 years. Longer terms lower monthly payments but increase total interest.\n\nFIXED VS. REPRICING RATES — Rates are usually fixed for an initial period (1–5 years) then repriced. Locking a longer fixed period offers certainty.\n\nLOAN-TO-VALUE (LTV) — Banks commonly lend up to 80% of appraised value for residential properties.\n\nREQUIREMENTS — Proof of income (ITR, COE, bank statements), valid IDs, and for self-employed buyers, business documents. Foreign nationals may access peso loans for condominium units.\n\nSecuring an in-principle approval before making offers signals serious intent to sellers."],
        ['Property Viewing Checklist','viewing-checklist','checklist','What to look for when you walk through the door.',
         "A viewing is your opportunity to look beyond staging and photography. Bring this checklist:\n\nSTRUCTURE & CONDITION — Cracks, water stains, ceiling condition, window seals, drainage, and the age of major systems (roof, plumbing, electrical).\n\nLIGHT & ORIENTATION — Natural light, ventilation, and the direction the main living spaces face.\n\nNOISE & PRIVACY — Visit windows open and closed; check sightlines from neighboring properties.\n\nFUNCTIONAL DETAILS — Water pressure, mobile signal, number of outlets, storage, and parking dimensions.\n\nDOCUMENTS TO ASK ABOUT — Title status, updated real property tax receipts, association dues, and any ongoing assessments or disputes.\n\nTake photos and notes. Compare at least three properties before deciding — and never hesitate to schedule a second viewing at a different time of day."],
        ['Legal Documentation & Requirements','legal-docs','file','The paperwork that protects your ownership.',
         "Clean documentation is the foundation of a secure purchase. Your threestack consultant coordinates with counsel to verify:\n\nCERTIFIED TRUE COPY OF TITLE — Obtained from the Registry of Deeds to confirm ownership and check for liens, encumbrances or annotations.\n\nTAX DECLARATIONS & RECEIPTS — Updated real property tax clearances.\n\nDEED OF ABSOLUTE SALE — The principal contract transferring ownership, executed before a notary public.\n\nCAPITAL GAINS & DOCUMENTARY TAXES — Settled with the BIR to obtain the Certificate Authorizing Registration (CAR/eCAR).\n\nCONDOMINIUM-SPECIFIC — Master deed, condominium certificate of title (CCT), association dues clearance and management certificate.\n\nFor foreign buyers: the Condominium Act permits foreign ownership of condo units (within the 40% foreign cap), while land ownership is restricted — your consultant can explain compliant structures."],
        ['Property Reservation Process','reservation-process','calendar','From offer to reserved: securing your chosen property.',
         "Once you have chosen your property, the reservation process formally takes it off the market while documentation is prepared.\n\n1. LETTER OF INTENT / OFFER — You submit a written offer stating price, terms and conditions.\n2. ACCEPTANCE & EARNEST MONEY — Upon seller acceptance, a reservation fee or earnest money (typically ₱100,000–₱500,000, credited to the price) secures the property.\n3. DUE DILIGENCE PERIOD — Title verification and document review proceed, usually 15–30 days.\n4. CONTRACT SIGNING — The Deed of Absolute Sale or Contract to Sell is executed.\n5. DOWN PAYMENT & FINANCING — Settlement of equity and loan takeout.\n\nThroughout, your consultant coordinates between seller, bank and counsel, keeping every step documented."],
        ['Ownership Transfer Process','transfer-process','key','The final steps to making it yours.',
         "After the sale is executed and taxes settled, ownership is formally transferred to your name:\n\n1. BIR FILING — Capital gains tax (6%, typically seller's account) and documentary stamp tax are filed; the eCAR is issued.\n2. REGISTRY OF DEEDS — The deed and eCAR are submitted; a new Transfer Certificate of Title (or CCT) is issued in your name.\n3. TAX DECLARATION — The municipal assessor issues a new tax declaration under your name.\n4. UTILITIES & ASSOCIATION — Accounts for water, power, and homeowners/condo association are transferred.\n\nThe full transfer typically completes within 30–90 days after signing. threestack's liaison team manages each filing and follows up government offices on your behalf."],
    ];
    foreach($guides as $gi=>$g) { $g[] = $gi+1; $bg->execute($g); }
    out("[+] Buying guide sections created");

    /* ---------------- FAQs ---------------- */
    $fq = $pdo->prepare("INSERT INTO faqs (question,answer,sort_order) VALUES (?,?,?)");
    $faqs = [
        ['Can foreigners buy property in the Philippines?','Foreign nationals may purchase condominium units (within the 40% foreign ownership cap per building) and may lease land long-term. Direct ownership of land is restricted to Filipino citizens, though foreign buyers may acquire through a Filipino spouse or corporation meeting legal requirements.',1],
        ['How much is the typical down payment?','Most banks require 20% of the purchase price as down payment. Pre-selling developments may offer terms from 10% spread over the construction period, while resale transactions usually expect 20–30% before loan takeout.',2],
        ['What taxes and fees should I budget for?','Budget roughly 5–8% on top of the price: documentary stamp tax (1.5%), transfer tax (0.5–0.75%), registration fees, notarial fees, and miscellaneous processing costs. Capital gains tax (6%) is conventionally the seller\'s account.',3],
        ['How long does the buying process take?','From accepted offer to title transfer, expect 60–120 days for resale properties with financing, and 30–60 days for cash transactions. Pre-selling units follow the developer\'s construction timeline.',4],
        ['Do I need a real estate broker or agent?','While not legally required, a licensed professional protects your interests — verifying titles, negotiating terms, coordinating banks and lawyers, and managing the extensive documentation involved in Philippine transfers.',5],
        ['What is the difference between a CCT and a TCT?','A Transfer Certificate of Title (TCT) covers land and houses. A Condominium Certificate of Title (CCT) covers condominium units, including a share in the common areas of the development.',6],
        ['Can I view a property before deciding?','Absolutely. We encourage multiple viewings at different times of day. Simply submit a viewing request through any property page and our team will confirm a schedule within 24 hours.',7],
        ['Are your listings verified?','Yes. Every threestack listing undergoes title verification and documentation review before publication. Property details are provided by sellers and verified against official records.',8],
    ];
    foreach($faqs as $f) $fq->execute($f);
    out("[+] FAQs created");

    /* ---------------- Settings ---------------- */
    $st = $pdo->prepare("INSERT INTO system_settings (setting_key,setting_value) VALUES (?,?)");
    $settings = [
        ['site_name','threestack'],['tagline','Exceptional Homes. Extraordinary Living.'],
        ['contact_email','inquiries@threestack.com'],['contact_phone','+63 2 8888 7777'],
        ['contact_mobile','+63 917 888 7777'],['office_address','Level 28, Pacific Star Building, Sen. Gil Puyat Avenue, Makati City 1200'],
        ['office_hours','Monday – Saturday, 9:00 AM – 6:00 PM'],
        ['facebook','https://facebook.com'],['instagram','https://instagram.com'],
        ['linkedin','https://linkedin.com'],['twitter','https://twitter.com'],
        ['currency','₱'],['hero_image','uploads/properties/hero.jpg'],
        ['hero_title','Find Your Extraordinary Address'],['hero_subtitle','Curated luxury residences across the Philippines\' most coveted locations.'],
        ['about_text','For over fifteen years, threestack has represented the finest residential properties in the Philippines. Our consultants combine deep market intelligence with discreet, personalized service — guiding buyers, sellers and investors through every detail of premium real estate.'],
        ['items_per_page','9'],
    ];
    foreach($settings as $s) $st->execute($s);
    out("[+] Settings created");

    /* ---------------- Sample appointments & inquiries ---------------- */
    $ap = $pdo->prepare("INSERT INTO appointments (property_id,salesperson_id,customer_name,customer_email,customer_phone,preferred_date,preferred_time,message,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,?)");
    $ap->execute([1,1,'Jonathan Reyes','jonathan.reyes@email.com','+63 917 555 0101',date('Y-m-d',strtotime('+3 days')),'10:00 AM','Interested in the terrace and parking details.','Confirmed',date('Y-m-d H:i:s',strtotime('-2 days'))]);
    $ap->execute([2,2,'Beatrice Gonzales','bea.gonzales@email.com','+63 917 555 0102',date('Y-m-d',strtotime('+5 days')),'02:00 PM','Would like to see the garden and pool area.','Pending',date('Y-m-d H:i:s',strtotime('-1 days'))]);
    $ap->execute([6,5,'Kenji Nakamura','k.nakamura@email.com','+63 917 555 0103',date('Y-m-d',strtotime('+7 days')),'09:00 AM','Visiting from abroad — only available that week.','Pending',date('Y-m-d H:i:s',strtotime('-20 hours'))]);
    $ap->execute([4,5,'Patricia Uy','patricia.uy@email.com','+63 917 555 0104',date('Y-m-d',strtotime('+2 days')),'04:30 PM',null,'Pending',date('Y-m-d H:i:s',strtotime('-5 hours'))]);
    $ap->execute([8,2,'Daniel Villar','dan.villar@email.com','+63 917 555 0105',date('Y-m-d',strtotime('-10 days')),'10:00 AM','Completed viewing last week.','Completed',date('Y-m-d H:i:s',strtotime('-12 days'))]);
    $ap->execute([3,4,'Andrea Lao','andrea.lao@email.com','+63 917 555 0106',date('Y-m-d',strtotime('-15 days')),'01:30 PM','Client rescheduled then confirmed.','Completed',date('Y-m-d H:i:s',strtotime('-20 days'))]);
    out("[+] Sample appointments created");

    $iq = $pdo->prepare("INSERT INTO inquiries (name,email,phone,subject,property_id,salesperson_id,message,status,created_at) VALUES (?,?,?,?,?,?,?,?,?)");
    $iq->execute(['Michael Tan','michael.tan@email.com','+63 917 555 0201','Payment terms inquiry',1,1,'Is the developer open to a staggered down payment structure for the Aurora Penthouse?','New',date('Y-m-d H:i:s',strtotime('-3 hours'))]);
    $iq->execute(['Lorraine Chua','lorraine.chua@email.com','+63 917 555 0202','Availability confirmation',6,5,'Confirming Casa Del Mar is still available. Planning a Cebu trip next month to view.','Contacted',date('Y-m-d H:i:s',strtotime('-1 days'))]);
    $iq->execute(['Robert Lim','robert.lim@email.com',null,'General investment question',null,4,'Which emerging districts would you recommend for a ₱20M investment budget?','In Progress',date('Y-m-d H:i:s',strtotime('-2 days'))]);
    $iq->execute(['Grace Pascual','grace.pascual@email.com','+63 917 555 0204','Property viewing follow-up',8,2,'Thank you for the Tagaytay viewing. Could we get the updated lot plan and title copy?','Resolved',date('Y-m-d H:i:s',strtotime('-4 days'))]);
    out("[+] Sample inquiries created");

    $pdo->exec("INSERT INTO notifications (role_target,title,message,type,link) VALUES ('admin','Welcome to threestack\'s','System installed successfully. 14 properties, 6 consultants seeded.','success','admin/index.php')");

    file_put_contents($lockFile, date('c'));
    out("\n[DONE] Installation complete.");
    out("Admin login:    admin@threestack.com / admin123");
    out("Agent login:    maria.santos@threestack.com / agent123");
    if(!$isCli) out("\nYou may now delete install.php.");
} catch (Throwable $e) {
    out("[ERROR] ".$e->getMessage());
    exit(1);
}
if(!$isCli) echo '</pre>';
