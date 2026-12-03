
// $search = '0016700978';
// $sql = "SELECT * From tbl_contractduetable WHERE CONCAT (ct_no) LIKE '%$search%'";
// $stmt = $connection->query($sql);
// while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
//     $dueamnt += $row["dueamnt"];
// }

// if (!empty($events['events'])) {
//     foreach ($events['events'] as $event) {
//         if ($event['type'] == 'message' && $event['message']['type'] == 'text') {
//             $userId = $event['source']['userId'];
//             filter($userId);

//             $replyToken = $event['replyToken'];
//             $userMessage = $event['message']['text'] ?? '';
//             file_put_contents("log.txt", "UserID: " . $search . "\n" . "ps_id: " . $ps_id, FILE_APPEND);

//             // replyToUser($replyToken, $userMessage, $dueamnt); // ส่งข้อความผู้ใช้ไปให้ฟังก์ชัน

//         }
//     }
// }

// function filter($userId)
// {
//     require('../line_bot/database/postgrescn.php');

//     $sql = "SELECT * From tbl_member WHERE CONCAT (ps_lineid) LIKE '%$userId'";
//     $stmt = $connection->query($sql);
//     while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
//         $ps_id = $row["ps_id"];
//     }
//      file_put_contents("log.txt", "UserID: " . $search . "\n" . "ps_id: " . $ps_id, FILE_APPEND);
// }

// $sql_due = "SELECT * From tbl_contractduetable WHERE CONCAT (ct_no) LIKE '%$ct_no%'";
// $stmt = $connection->query($sql_due);
// while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
//     $dueamnt += $row["dueamnt"];
// }

// return $dueamnt;


        // $sql_ct = "SELECT * From tbl_contract WHERE CONCAT (ps_id) LIKE '%$search%'";
        // $stmt = $connection->query($sql_ct);
        // if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        //     $ct_no += $row["ct_no"];


        //     // $sql_due = "SELECT * From tbl_contractduetable WHERE CONCAT (ct_no) LIKE '%$ct_no%'";
        //     // $stmt = $connection->query($sql_due);
        //     // while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        //     //     $dueamnt += $row["dueamnt"];
        //     // }

        //     // return $dueamnt;
        // }