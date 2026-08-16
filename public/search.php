<?php
/* Đoạn mã xử lý PHP. */

define('TITLE', 'Tìm kiếm Trích dẫn');

require_once __DIR__ . '/../partials/header.php';
require_once __DIR__ . '/../partials/footer.php';

$error_message = null;
$reason = null;
$sources = [];
$quotes = [];

$keyword = trim($_GET['keyword'] ?? '');
$selected_source = trim($_GET['source'] ?? '');

try {
    $pdo = get_database_connection();

    $source_statement = $pdo->query('SELECT DISTINCT source FROM quotes ORDER BY source ASC');
    $sources = $source_statement->fetchAll(PDO::FETCH_COLUMN);

    $query = 'SELECT id, quote, source, favorite FROM quotes WHERE 1=1';
    $params = [];

    if ($keyword !== '') {
        $query .= ' AND quote ILIKE ?'; 
        $params[] = '%' . $keyword . '%';
    }

    if ($selected_source !== '') {
        $query .= ' AND source = ?';
        $params[] = $selected_source;
    }

    $query .= ' ORDER BY date_entered DESC';

    // 3. Thực thi truy vấn
    $statement = $pdo->prepare($query);
    $statement->execute($params);
    $quotes = $statement->fetchAll();

} catch (PDOException $e) {
    $error_message = 'Không thể lấy dữ liệu tìm kiếm';
    $reason = $e->getMessage();
}

?>

<?php render_page_header(); ?>

<h2>Tìm kiếm Trích dẫn</h2>

<?php if (!empty($error_message)): ?>
    <?php include __DIR__ . '/../partials/show_error.php'; ?>
<?php endif; ?>

<form action="search.php" method="get">
    <p>
        <label>Từ khóa tìm kiếm:
            <input type="text" name="keyword" value="<?= html_escape($keyword) ?>">
        </label>
    </p>
    <p>
        <label>Nguồn/Tác giả:
            <select name="source">
                <option value="">-- Tất cả nguồn --</option>
                <?php foreach ($sources as $src): ?>
                    <option value="<?= html_escape($src) ?>" <?= $selected_source === $src ? 'selected' : '' ?>>
                        <?= html_escape($src) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    </p>
    <p><input type="submit" value="Tìm kiếm"></p>
</form>

<hr>

<?php if (empty($error_message)): ?>
    <?php if (!empty($quotes)): ?>
        <?php foreach ($quotes as $quote): ?>
            <div>
                <blockquote><?= html_escape($quote['quote']) ?></blockquote>
                <p>- <?= html_escape($quote['source']) ?>
                    <?php if (!empty($quote['favorite'])): ?>
                        <strong> | Yêu thích!</strong>
                    <?php endif; ?>
                </p>
            </div>
            <br>
        <?php endforeach; ?>
    <?php else: ?>
        <p>Không tìm thấy trích dẫn nào phù hợp.</p>
    <?php endif; ?>
<?php endif; ?>

<?php render_page_footer(); ?>