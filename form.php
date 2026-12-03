<?php require 'db.php'; ?>

<form method="POST" action="add_message.php">
    <label>ข้อความ:</label><br>
    <textarea name="message" required></textarea><br><br>

    <label>เวลาส่ง (Y-m-d H:i:s):</label><br>
    <input type="text" name="scheduled_time" required><br><br>

    <label>LINE User ID:</label><br>
    <select name="user_id" required>
        <?php
        $result = $conn->query("SELECT user_id FROM line_users ORDER BY added_at DESC");
        while ($row = $result->fetch_assoc()) {
            echo "<option value='{$row['user_id']}'>{$row['user_id']}</option>";
        }
        ?>
    </select><br><br>

    <button type="submit">บันทึกข้อความ</button>
</form>
