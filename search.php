<?php
include 'db.php';

$q    = '%' . $conn->real_escape_string($_GET['q'] ?? '') . '%';
$stmt = $conn->prepare("SELECT * FROM products WHERE product_name LIKE ? OR category LIKE ? ORDER BY date DESC");
$stmt->bind_param("ss", $q, $q);
$stmt->execute();
$result = $stmt->get_result();

$i = 1;
while ($p = $result->fetch_assoc()):
    $qty = $p['quantity'];
    $cls = $qty < 10 ? 'badge-low' : ($qty < 30 ? 'badge-warn' : 'badge-ok');
?>
<tr>
    <td style="color:var(--latte)"><?php echo $i++; ?></td>
    <td><?php echo htmlspecialchars($p['product_name']); ?></td>
    <td><span class="badge badge-ok"><?php echo htmlspecialchars($p['category']); ?></span></td>
    <td><span class="badge <?php echo $cls; ?>"><?php echo $qty; ?></span></td>
    <td><?php echo number_format($p['price'], 2); ?></td>
    <td style="color:var(--latte)"><?php echo $p['date']; ?></td>
    <td>
        <div class="action-btns">
            <button class="btn-sm btn-edit" onclick="openEdit(
                <?php echo $p['id']; ?>,
                '<?php echo addslashes($p['product_name']); ?>',
                '<?php echo addslashes($p['category']); ?>',
                <?php echo $p['quantity']; ?>,
                <?php echo $p['price']; ?>,
                '<?php echo $p['date']; ?>'
            )">Edit</button>
            <button class="btn-sm btn-del" onclick="confirmDelete(<?php echo $p['id']; ?>, '<?php echo addslashes($p['product_name']); ?>')">Delete</button>
        </div>
    </td>
</tr>
<?php endwhile;

if ($result->num_rows === 0): ?>
<tr><td colspan="7" style="text-align:center;color:var(--latte);padding:30px;">No products match your search.</td></tr>
<?php endif;

$stmt->close();
$conn->close();
?>
