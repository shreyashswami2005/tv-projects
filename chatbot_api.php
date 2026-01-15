<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require __DIR__ . '/config.php';

header('Content-Type: application/json');

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (empty($query)) {
    echo json_encode(['response' => 'Please ask me something about your TV shop!']);
    exit;
}

$query_lower = strtolower($query);

try {
    $response = '';

    // Handle detailed customer list queries
    if (preg_match('/(?:list|show|who).*?(?:all|my).*?(?:customer|customers|client|clients)/i', $query) ||
        preg_match('/(?:customer|customers).*?(?:list|details|information)/i', $query) ||
        preg_match('/(?:tell me about|what are).*?(?:my customer|customers)/i', $query)) {

        $stmt = $pdo->query('SELECT id, name, email, phone, credit_balance, created_at FROM customers ORDER BY name');
        $customers = $stmt->fetchAll();

        if (empty($customers)) {
            $response = "You don't have any customers in your database yet. Start by adding some customers through the Customers page.";
        } else {
            $response = "Here are your customers:\n\n";
            foreach ($customers as $customer) {
                $response .= "👤 **{$customer['name']}**\n";
                if ($customer['email']) $response .= "   Email: {$customer['email']}\n";
                if ($customer['phone']) $response .= "   Phone: {$customer['phone']}\n";
                $response .= "   Credit Balance: $" . number_format($customer['credit_balance'], 2) . "\n";
                $response .= "   Joined: " . date('M j, Y', strtotime($customer['created_at'])) . "\n\n";
            }
        }
    }

    // Handle specific customer queries
    elseif (preg_match('/(?:tell me about|what about|who is|customer).*?(\w+.*)/i', $query, $matches)) {
        $customer_name = trim($matches[1]);

        // Remove common words to get the actual name
        $customer_name = preg_replace('/^(customer|client|about|is|tell me|what|who|the)\s+/i', '', $customer_name);

        $stmt = $pdo->prepare('SELECT id, name, email, phone, credit_balance, created_at FROM customers WHERE name LIKE ? LIMIT 1');
        $stmt->execute(['%' . $customer_name . '%']);
        $customer = $stmt->fetch();

        if ($customer) {
            $response = "Here's information about **{$customer['name']}**:\n\n";

            if ($customer['email']) $response .= "📧 Email: {$customer['email']}\n";
            if ($customer['phone']) $response .= "📱 Phone: {$customer['phone']}\n";
            $response .= "💰 Credit Balance: $" . number_format($customer['credit_balance'], 2) . "\n";
            $response .= "📅 Joined: " . date('M j, Y', strtotime($customer['created_at'])) . "\n\n";

            // Get customer's purchase history
            $stmt = $pdo->prepare('
                SELECT s.total_price, s.sale_date, s.payment_mode, i.name as product_name, s.quantity
                FROM sales s
                JOIN inventory i ON s.inventory_id = i.id
                WHERE s.customer_id = ?
                ORDER BY s.sale_date DESC
                LIMIT 5
            ');
            $stmt->execute([$customer['id']]);
            $purchases = $stmt->fetchAll();

            if (!empty($purchases)) {
                $response .= "🛒 Recent Purchases:\n";
                foreach ($purchases as $purchase) {
                    $response .= "   • {$purchase['quantity']}x {$purchase['product_name']} - $" . number_format($purchase['total_price'], 2);
                    $response .= " (" . date('M j', strtotime($purchase['sale_date'])) . ", {$purchase['payment_mode']})\n";
                }

                // Calculate total spent
                $stmt = $pdo->prepare('SELECT SUM(total_price) as total_spent, COUNT(*) as total_purchases FROM sales WHERE customer_id = ?');
                $stmt->execute([$customer['id']]);
                $stats = $stmt->fetch();
                $response .= "\n📊 Total spent: $" . number_format($stats['total_spent'], 2) . " across {$stats['total_purchases']} purchase" . ($stats['total_purchases'] == 1 ? '' : 's');
            } else {
                $response .= "This customer hasn't made any purchases yet.";
            }
        } else {
            $response = "I couldn't find a customer named '{$customer_name}'. Try asking for a list of all customers or check the spelling.";
        }
    }

    // Handle customer purchase history queries
    elseif (preg_match('/(?:purchase|buy|transaction).*?(?:history|record|activity).*?(?:customer|client)?\s*(\w+.*)?/i', $query, $matches)) {
        $customer_name = isset($matches[1]) ? trim($matches[1]) : '';

        if (empty($customer_name)) {
            $response = "Please specify which customer's purchase history you'd like to see. For example: 'purchase history for John Doe'";
        } else {
            // Remove common words
            $customer_name = preg_replace('/^(for|of|by|customer|client)\s+/i', '', $customer_name);

            $stmt = $pdo->prepare('SELECT id, name FROM customers WHERE name LIKE ? LIMIT 1');
            $stmt->execute(['%' . $customer_name . '%']);
            $customer = $stmt->fetch();

            if ($customer) {
                $stmt = $pdo->prepare('
                    SELECT s.total_price, s.sale_date, s.payment_mode, s.bill_number, i.name as product_name, s.quantity
                    FROM sales s
                    JOIN inventory i ON s.inventory_id = i.id
                    WHERE s.customer_id = ?
                    ORDER BY s.sale_date DESC
                    LIMIT 10
                ');
                $stmt->execute([$customer['id']]);
                $purchases = $stmt->fetchAll();

                if (!empty($purchases)) {
                    $response = "**{$customer['name']}'s Purchase History:**\n\n";
                    foreach ($purchases as $purchase) {
                        $response .= "📄 Bill #{$purchase['bill_number']}\n";
                        $response .= "   {$purchase['quantity']}x {$purchase['product_name']}\n";
                        $response .= "   $" . number_format($purchase['total_price'], 2) . " ({$purchase['payment_mode']})\n";
                        $response .= "   " . date('M j, Y', strtotime($purchase['sale_date'])) . "\n\n";
                    }
                } else {
                    $response = "{$customer['name']} hasn't made any purchases yet.";
                }
            } else {
                $response = "I couldn't find a customer named '{$customer_name}'. Try asking for a list of all customers first.";
            }
        }
    }

    // Handle top customers by spending
    elseif (preg_match('/(?:top|best|highest|most).*?(?:customer|customers|client|clients).*?(?:spend|spent|buy|purchase)/i', $query) ||
            preg_match('/(?:customer|customers).*?(?:spend|spent).*?(?:most|top|highest)/i', $query)) {

        $stmt = $pdo->query('
            SELECT c.name, SUM(s.total_price) as total_spent, COUNT(s.id) as purchase_count
            FROM customers c
            LEFT JOIN sales s ON c.id = s.customer_id
            GROUP BY c.id, c.name
            HAVING total_spent > 0
            ORDER BY total_spent DESC
            LIMIT 5
        ');
        $top_customers = $stmt->fetchAll();

        if (!empty($top_customers)) {
            $response = "🏆 **Your Top Customers by Spending:**\n\n";
            $rank = 1;
            foreach ($top_customers as $customer) {
                $response .= "{$rank}. **{$customer['name']}**\n";
                $response .= "   Total Spent: $" . number_format($customer['total_spent'], 2) . "\n";
                $response .= "   Purchases: {$customer['purchase_count']}\n\n";
                $rank++;
            }
        } else {
            $response = "You don't have any customer purchase data yet. Start recording sales to see top customers.";
        }
    }

    // Handle credit/owing customers details
    elseif (preg_match('/(?:credit|owing|owe|debt).*?(?:customer|customers|client|clients).*?(?:details?|list|info)/i', $query) ||
            preg_match('/(?:who|which).*?(?:customer|customers).*?(?:credit|owe|owing)/i', $query)) {

        $stmt = $pdo->query('SELECT name, credit_balance, email, phone FROM customers WHERE credit_balance > 0 ORDER BY credit_balance DESC');
        $credit_customers = $stmt->fetchAll();

        if (!empty($credit_customers)) {
            $response = "💳 **Customers with Outstanding Credit:**\n\n";
            $total_credit = 0;
            foreach ($credit_customers as $customer) {
                $response .= "👤 **{$customer['name']}**\n";
                $response .= "   Owes: $" . number_format($customer['credit_balance'], 2) . "\n";
                if ($customer['email']) $response .= "   Email: {$customer['email']}\n";
                if ($customer['phone']) $response .= "   Phone: {$customer['phone']}\n";
                $response .= "\n";
                $total_credit += $customer['credit_balance'];
            }
            $response .= "📊 **Total Outstanding Credit: $" . number_format($total_credit, 2) . "**";
        } else {
            $response = "Great! You don't have any customers with outstanding credit balances.";
        }
    }

    // Handle recent customer activity
    elseif (preg_match('/(?:recent|latest|new).*?(?:customer|customers|client|clients)/i', $query)) {
        $stmt = $pdo->query('SELECT name, created_at FROM customers ORDER BY created_at DESC LIMIT 5');
        $recent_customers = $stmt->fetchAll();

        if (!empty($recent_customers)) {
            $response = "🆕 **Your Most Recent Customers:**\n\n";
            foreach ($recent_customers as $customer) {
                $response .= "👤 **{$customer['name']}**\n";
                $response .= "   Joined: " . date('M j, Y', strtotime($customer['created_at'])) . "\n\n";
            }
        } else {
            $response = "You don't have any customers in your database yet.";
        }
    }

    // Handle customer count queries
    elseif (preg_match('/(?:how many|number of|count|total).*?(?:customer|customers|client|clients)/i', $query) ||
            preg_match('/(?:customer|customers).*?(?:count|number|total|list)/i', $query)) {

        $stmt = $pdo->query('SELECT COUNT(*) as count FROM customers');
        $result = $stmt->fetch();
        $count = $result['count'];

        if ($count == 0) {
            $response = "You don't have any customers in your database yet. Start by adding some customers through the Customers page.";
        } else {
            $response = "You have {$count} customer" . ($count == 1 ? '' : 's') . " in your database.";
        }
    }

    // Handle inventory count queries
    elseif (preg_match('/(?:how many|number of|count|total).*?(?:product|products|item|items|tv|tvs|inventory)/i', $query) ||
            preg_match('/(?:product|products|item|items|tv|tvs|inventory).*?(?:count|number|total)/i', $query)) {

        $stmt = $pdo->query('SELECT COUNT(*) as count FROM inventory');
        $result = $stmt->fetch();
        $count = $result['count'];

        if ($count == 0) {
            $response = "You don't have any products in your inventory yet. Add some TV models through the Inventory page.";
        } else {
            $response = "You have {$count} product" . ($count == 1 ? '' : 's') . " in your inventory.";
        }
    }

    // Handle sales count queries
    elseif (preg_match('/(?:how many|number of|count|total).*?(?:sale|sales|transaction|transactions|order|orders)/i', $query) ||
            preg_match('/(?:sale|sales|transaction|transactions|order|orders).*?(?:count|number|total)/i', $query)) {

        $stmt = $pdo->query('SELECT COUNT(*) as count FROM sales');
        $result = $stmt->fetch();
        $count = $result['count'];

        if ($count == 0) {
            $response = "You haven't recorded any sales yet. Start recording sales through the Sales page or Quick Sale on the dashboard.";
        } else {
            $response = "You have recorded {$count} sale" . ($count == 1 ? '' : 's') . " in total.";
        }
    }

    // Handle today's sales
    elseif (preg_match('/(?:today|todays).*?(?:sale|sales|transaction|transactions)/i', $query)) {
        $stmt = $pdo->prepare('SELECT COUNT(*) as count, SUM(total_price) as total FROM sales WHERE DATE(sale_date) = CURDATE()');
        $stmt->execute();
        $result = $stmt->fetch();
        $count = $result['count'];
        $total = $result['total'] ?? 0;

        if ($count == 0) {
            $response = "You haven't made any sales today yet.";
        } else {
            $response = "Today you have {$count} sale" . ($count == 1 ? '' : 's') . " totaling $" . number_format($total, 2) . ".";
        }
    }

    // Handle total revenue
    elseif (preg_match('/(?:total|overall|all).*?(?:revenue|income|sales|amount|money)/i', $query) ||
            preg_match('/(?:revenue|income|sales).*?(?:total|overall|all)/i', $query)) {

        $stmt = $pdo->query('SELECT SUM(total_price) as total FROM sales');
        $result = $stmt->fetch();
        $total = $result['total'] ?? 0;

        $response = "Your total revenue from all sales is $" . number_format($total, 2) . ".";
    }

    // Handle low stock alerts
    elseif (preg_match('/(?:low|out of).*?(?:stock|inventory)/i', $query) ||
            preg_match('/(?:stock|inventory).*?(?:low|alert|warning)/i', $query)) {

        $stmt = $pdo->query('SELECT COUNT(*) as count FROM inventory WHERE stock_quantity <= 5');
        $result = $stmt->fetch();
        $count = $result['count'];

        if ($count == 0) {
            $response = "Great! All your products are well stocked. No low stock alerts at the moment.";
        } else {
            $response = "You have {$count} product" . ($count == 1 ? '' : 's') . " with low stock (5 or fewer items). Check the Alerts page for details.";
        }
    }

    // Handle recent sales
    elseif (preg_match('/(?:recent|latest|last).*?(?:sale|sales|transaction|transactions)/i', $query)) {
        $stmt = $pdo->query('SELECT COUNT(*) as count FROM sales WHERE sale_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)');
        $result = $stmt->fetch();
        $count = $result['count'];

        if ($count == 0) {
            $response = "You haven't had any sales in the last 7 days.";
        } else {
            $response = "You have {$count} sale" . ($count == 1 ? '' : 's') . " in the last 7 days.";
        }
    }

    // Handle credit customers
    elseif (preg_match('/(?:credit|owing|owe).*?(?:customer|customers|client|clients)/i', $query) ||
            preg_match('/(?:customer|customers).*?(?:credit|owing|owe)/i', $query)) {

        $stmt = $pdo->query('SELECT COUNT(*) as count FROM customers WHERE credit_balance > 0');
        $result = $stmt->fetch();
        $count = $result['count'];

        if ($count == 0) {
            $response = "You don't have any customers with outstanding credit balances.";
        } else {
            $response = "You have {$count} customer" . ($count == 1 ? '' : 's') . " with outstanding credit balances. Check the Customers page for details.";
        }
    }

    // Handle general knowledge/world questions
    elseif (preg_match('/(?:what|who|when|where|why|how|tell me).*?(?:about|is|are|was|were|the|an|a)?\s*(.+)/i', $query, $matches)) {
        $topic = trim(strtolower($matches[1]));

        // Comprehensive knowledge base for technical and general questions
        $knowledge_base = [
            // Geography & Countries
            'capital of india' => 'New Delhi is the capital of India.',
            'capital of usa' => 'Washington, D.C. is the capital of the United States.',
            'capital of china' => 'Beijing is the capital of China.',
            'capital of japan' => 'Tokyo is the capital of Japan.',
            'capital of uk' => 'London is the capital of the United Kingdom.',
            'capital of france' => 'Paris is the capital of France.',
            'capital of germany' => 'Berlin is the capital of Germany.',
            'capital of australia' => 'Canberra is the capital of Australia.',
            'capital of brazil' => 'Brasília is the capital of Brazil.',
            'capital of russia' => 'Moscow is the capital of Russia.',
            'capital of canada' => 'Ottawa is the capital of Canada.',
            'capital of italy' => 'Rome is the capital of Italy.',
            'capital of spain' => 'Madrid is the capital of Spain.',
            'capital of mexico' => 'Mexico City is the capital of Mexico.',
            'capital of south korea' => 'Seoul is the capital of South Korea.',
            'largest country' => 'Russia is the largest country in the world by land area (16.4 million km²).',
            'smallest country' => 'Vatican City is the smallest country in the world (0.44 km²).',
            'longest river' => 'The Nile River is considered the longest river in the world (6,650 km).',
            'highest mountain' => 'Mount Everest is the highest mountain in the world (8,848 meters above sea level).',
            'deepest ocean' => 'The Pacific Ocean is the deepest and largest ocean, covering about 46% of Earth\'s water surface.',

            // Science & Technology
            'speed of light' => 'Light travels at approximately 299,792,458 meters per second in a vacuum.',
            'gravity' => 'Gravity is the force that attracts objects toward the center of Earth. On Earth, it accelerates objects at 9.8 m/s².',
            'water boils' => 'Water boils at 100°C (212°F) at sea level atmospheric pressure.',
            'human body' => 'The human body has 206 bones, about 78 organs, and contains approximately 37.2 trillion cells.',
            'dna' => 'DNA (Deoxyribonucleic acid) is the molecule that carries genetic information in living organisms.',
            'photosynthesis' => 'Photosynthesis is the process by which plants convert sunlight, carbon dioxide, and water into glucose and oxygen.',
            'periodic table' => 'The periodic table organizes 118 known chemical elements by atomic number and properties.',
            'big bang' => 'The Big Bang theory suggests the universe began about 13.8 billion years ago from a hot, dense state.',
            'black hole' => 'A black hole is a region in space where gravity is so strong that nothing, not even light, can escape.',
            'artificial intelligence' => 'Artificial Intelligence (AI) is the simulation of human intelligence in machines designed to think and learn.',
            'machine learning' => 'Machine learning is a subset of AI that enables computers to learn and improve from experience without explicit programming.',
            'blockchain' => 'Blockchain is a distributed ledger technology that maintains a continuously growing list of records secured by cryptography.',
            'internet' => 'The Internet is a global network of interconnected computer networks that use standardized communication protocols.',
            'cloud computing' => 'Cloud computing delivers computing services over the internet, including storage, processing power, and applications.',
            '5g' => '5G is the fifth generation of wireless technology, offering faster speeds, lower latency, and more device connections.',
            'quantum computing' => 'Quantum computing uses quantum mechanics principles to perform complex calculations beyond classical computers\' capabilities.',

            // Programming & Computers
            'programming language' => 'A programming language is a formal language for writing computer programs and applications.',
            'python' => 'Python is a high-level programming language known for its simplicity and readability, widely used for web development, data science, and AI.',
            'javascript' => 'JavaScript is a programming language primarily used for web development to create interactive websites.',
            'html' => 'HTML (HyperText Markup Language) is the standard markup language for creating web pages and web applications.',
            'css' => 'CSS (Cascading Style Sheets) is used to describe the presentation of web pages, including colors, layout, and fonts.',
            'php' => 'PHP is a server-side scripting language designed for web development and can be embedded into HTML.',
            'database' => 'A database is an organized collection of data stored and accessed electronically for easy retrieval and management.',
            'sql' => 'SQL (Structured Query Language) is used to communicate with and manipulate databases.',
            'api' => 'API (Application Programming Interface) is a set of rules and protocols for accessing a software application or web service.',
            'algorithm' => 'An algorithm is a step-by-step procedure for solving a problem or accomplishing a task in computer science.',
            'debugging' => 'Debugging is the process of finding and fixing errors (bugs) in computer programs.',
            'version control' => 'Version control systems track changes to files and coordinate work among multiple developers.',

            // History & Events
            'first president of usa' => 'George Washington was the first President of the United States, serving from 1789 to 1797.',
            'world war 1' => 'World War I (1914-1918) involved most of the world\'s great powers, resulting in about 16 million deaths.',
            'world war 2' => 'World War II (1939-1945) was the deadliest conflict in human history, with over 70 million deaths.',
            'moon landing' => 'The first moon landing occurred on July 20, 1969, when Apollo 11 astronauts Neil Armstrong and Buzz Aldrin walked on the moon.',
            'industrial revolution' => 'The Industrial Revolution began in Britain in the late 18th century, transforming economies from agrarian to industrial.',
            'renaissance' => 'The Renaissance was a period of cultural, artistic, political, and economic rebirth in Europe from the 14th to 17th centuries.',
            'cold war' => 'The Cold War (1947-1991) was a period of geopolitical tension between the United States and the Soviet Union.',
            'berlin wall' => 'The Berlin Wall divided East and West Berlin from 1961 to 1989, symbolizing the Cold War division of Germany.',

            // Health & Medicine
            'heart' => 'The human heart is a muscular organ that pumps blood throughout the body, beating about 100,000 times per day.',
            'brain' => 'The human brain weighs about 1.4 kg and contains approximately 86 billion neurons.',
            'vitamin c' => 'Vitamin C (ascorbic acid) is essential for immune function, collagen production, and acts as an antioxidant.',
            'coronavirus' => 'COVID-19 is a respiratory illness caused by SARS-CoV-2 virus, first identified in Wuhan, China in 2019.',
            'vaccine' => 'A vaccine stimulates the immune system to recognize and fight pathogens, preventing infectious diseases.',
            'antibiotics' => 'Antibiotics are medicines that fight bacterial infections by killing bacteria or preventing their growth.',
            'mental health' => 'Mental health refers to cognitive, behavioral, and emotional well-being, affecting how we think, feel, and act.',

            // Business & Economics
            'inflation' => 'Inflation is the rate at which the general level of prices for goods and services rises, decreasing purchasing power.',
            'stock market' => 'A stock market is a place where shares of publicly held companies are bought and sold.',
            'cryptocurrency' => 'Cryptocurrency is a digital currency secured by cryptography, operating independently of central banks.',
            'bitcoin' => 'Bitcoin is the first decentralized cryptocurrency, created in 2009 by an anonymous person or group using the name Satoshi Nakamoto.',
            'entrepreneur' => 'An entrepreneur is a person who organizes and operates a business, taking on financial risk to do so.',
            'marketing' => 'Marketing is the process of promoting and selling products or services, including market research and advertising.',

            // Sports & Entertainment
            'olympics' => 'The Olympic Games are an international sporting event held every four years, featuring summer and winter competitions.',
            'soccer' => 'Soccer (football) is the most popular sport worldwide, played between two teams of eleven players each.',
            'cricket' => 'Cricket is a bat-and-ball game played between two teams of eleven players on a field with a pitch at the center.',
            'tennis' => 'Tennis is a racket sport that can be played individually or in doubles, originated in 12th century France.',
            'basketball' => 'Basketball was invented by James Naismith in 1891 and is played between two teams of five players each.',
            'hollywood' => 'Hollywood is a neighborhood in Los Angeles, California, famous for its film industry and movie studios.',
            'oscars' => 'The Academy Awards (Oscars) are prestigious awards presented annually by the Academy of Motion Picture Arts and Sciences.',

            // Mathematics
            'pi' => 'Pi (π) is the ratio of a circle\'s circumference to its diameter, approximately equal to 3.14159.',
            'fibonacci' => 'The Fibonacci sequence is a series where each number is the sum of the two preceding ones: 0, 1, 1, 2, 3, 5, 8, 13...',
            'pythagoras theorem' => 'Pythagoras\' theorem states that in a right-angled triangle, the square of the hypotenuse equals the sum of squares of the other two sides.',
            'algebra' => 'Algebra is a branch of mathematics dealing with symbols and rules for manipulating those symbols.',
            'calculus' => 'Calculus is a branch of mathematics focused on limits, functions, derivatives, integrals, and infinite series.',

            // Languages & Culture
            'english language' => 'English is a West Germanic language spoken by about 1.5 billion people worldwide as a native or second language.',
            'spanish language' => 'Spanish is a Romance language spoken by about 580 million people, primarily in Spain and Latin America.',
            'chinese language' => 'Mandarin Chinese is the most spoken language in the world, with over 1 billion native speakers.',
            'arabic language' => 'Arabic is a Semitic language spoken by about 310 million people across the Middle East and North Africa.',
            'french language' => 'French is a Romance language spoken by about 280 million people worldwide.',
            'hindi language' => 'Hindi is an Indo-European language spoken by about 615 million people, mainly in India.',

            // Current Information
            'today' => 'Today is ' . date('l, F j, Y') . '.',
            'time' => 'The current time is ' . date('H:i:s') . ' UTC.',
            'weather' => 'I don\'t have access to current weather data. You might want to check a weather app or website for real-time information.',
            'news' => 'I don\'t have access to current news. You might want to check a news website or app for the latest updates.',
            'covid' => 'COVID-19 information changes frequently. Please check official health websites like WHO or CDC for current guidelines.',
            'population of world' => 'The world population is approximately 8 billion people, growing at about 1% per year.',

            // Space & Astronomy
            'solar system' => 'The solar system consists of the Sun and celestial objects bound by its gravity, including 8 planets, dwarf planets, asteroids, and comets.',
            'sun' => 'The Sun is a yellow dwarf star at the center of our solar system, containing 99.86% of the system\'s mass.',
            'earth' => 'Earth is the third planet from the Sun, the only known planet with life, and has one natural satellite (the Moon).',
            'mars' => 'Mars is the fourth planet from the Sun, known as the Red Planet due to iron oxide on its surface.',
            'jupiter' => 'Jupiter is the largest planet in our solar system, a gas giant with at least 79 moons.',
            'saturn' => 'Saturn is the sixth planet from the Sun, famous for its prominent ring system made of ice and rock particles.',
            'milky way' => 'The Milky Way is our galaxy, a spiral galaxy containing 100-400 billion stars, including our Sun.',
            'universe' => 'The universe is everything that exists, including all matter, energy, space, and time.',

            // Environment & Nature
            'climate change' => 'Climate change refers to long-term shifts in temperature and weather patterns, primarily caused by human activities.',
            'global warming' => 'Global warming is the increase in Earth\'s average surface temperature due to greenhouse gas emissions.',
            'recycling' => 'Recycling is the process of converting waste materials into reusable objects to reduce waste and conserve resources.',
            'renewable energy' => 'Renewable energy comes from natural sources that replenish themselves, like solar, wind, hydro, and geothermal power.',
            'deforestation' => 'Deforestation is the large-scale removal of forests, often for agriculture or urban development.',
            'biodiversity' => 'Biodiversity refers to the variety of life on Earth, including species diversity, genetic diversity, and ecosystem diversity.',
        ];

        // Check if we have an answer for this topic
        $found_answer = false;
        foreach ($knowledge_base as $key => $answer) {
            if (strpos($topic, $key) !== false || strpos($key, $topic) !== false) {
                $response = "🌍 **General Knowledge:**\n\n{$answer}";
                $found_answer = true;
                break;
            }
        }

        if (!$found_answer) {
            // For questions we don't know, provide a helpful response
            $response = "🌍 **General Question:**\n\nI don't have specific information about that topic in my knowledge base. However, I can help you with questions about:\n\n" .
                       "• Geography (capitals, countries, landmarks)\n" .
                       "• Basic science facts\n" .
                       "• Historical events\n" .
                       "• Current date and time\n\n" .
                       "For more detailed or current information, you might want to use a search engine or specialized app.\n\n" .
                       "💡 **Remember:** I'm primarily here to help with your TV shop management!";
        }
    }

    // Default response for unrecognized queries
    else {
        $response = "I'm not sure about that. Try asking about:\n\n" .
                   "👥 **Customers:**\n" .
                   "   • 'list all customers'\n" .
                   "   • 'tell me about [customer name]'\n" .
                   "   • 'purchase history for [customer name]'\n" .
                   "   • 'top customers by spending'\n" .
                   "   • 'customers with credit'\n" .
                   "   • 'recent customers'\n\n" .
                   "📦 **Inventory & Sales:**\n" .
                   "   • 'how many products do I have'\n" .
                   "   • 'total revenue'\n" .
                   "   • 'today's sales'\n" .
                   "   • 'low stock items'\n\n" .
                   "🌍 **General Knowledge:**\n" .
                   "   • 'what is the capital of India?'\n" .
                   "   • 'who was the first president of USA?'\n" .
                   "   • 'what is the speed of light?'\n" .
                   "   • 'what is the population of the world?'";
    }

    echo json_encode(['response' => $response]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
