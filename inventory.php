<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

include 'db.php';

$message = "";

    if (isset($_POST['delete_product'])) {
        $id   = (int)$_POST['product_id'];
        $stmt = $conn->prepare("DELETE FROM products WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute() ? $message = "Product deleted." : $message = "Error: " . $stmt->error;
        $stmt->close();
    }


$products = [];
$result   = $conn->query("SELECT * FROM products ORDER BY date DESC");
while ($row = $result->fetch_assoc()) $products[] = $row;

$conn->close();

$initials = strtoupper(substr($_SESSION['fullname'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brew & Stock  Inventory</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dash-body">

    <aside class="sidebar">
        <div class="sidebar-brand">
            <span class="bean-icon">B&amp;S</span>
            <h2>Brew & Stock</h2>
            <p>Inventory System</p>
        </div>

        <div class="nav-label">Navigation</div>
        <a href="dashboard.php" class="nav-item">
            Dashboard
        </a>
        <a href="inventory.php" class="nav-item active">
            Inventory
        </a>

        <div class="sidebar-bottom">
            <div class="user-mini">
                <div class="user-avatar"><?php echo $initials; ?></div>
                <div class="user-info">
                    <p><?php echo htmlspecialchars($_SESSION['fullname']); ?></p>
                    <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
            </div>
            <form class="logout-form" action="dashboard.php" method="POST">
                <button type="submit" name="logout" value="true">Sign Out</button>
            </form>
        </div>
    </aside>

    <main class="main-content">

        <div class="page-header">
            <h1>Inventory</h1>
            <p>Manage your products  add, edit, search, and remove items.</p>
        </div>

        <?php if ($message): ?>
        <div style="background:rgba(201,147,58,0.12);border:1px solid rgba(201,147,58,0.3);border-radius:8px;padding:10px 16px;margin-bottom:18px;font-size:13px;color:var(--gold);">
            <?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>

        <div class="inv-toolbar">
            <div class="search-box">
                <span class="search-icon">Search</span>
                <input type="text" id="search-input" placeholder="Search by product name or category" oninput="ajaxSearch(this.value)">
            </div>
            <button class="btn-add" onclick="openModal('add-modal')">+ Add Product</button>
        </div>

        <div class="inv-table-wrap">
            <table class="inv-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Date Added</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="search-results">
                    <?php foreach ($products as $i => $p): ?>
                    <tr>
                        <td style="color:var(--latte)"><?php echo $i + 1; ?></td>
                        <td><?php echo htmlspecialchars($p['product_name']); ?></td>
                        <td><span class="badge badge-ok"><?php echo htmlspecialchars($p['category']); ?></span></td>
                        <td>
                            <?php
                                $qty = $p['quantity'];
                                $cls = $qty < 10 ? 'badge-low' : ($qty < 30 ? 'badge-warn' : 'badge-ok');
                            ?>
                            <span class="badge <?php echo $cls; ?>"><?php echo $qty; ?></span>
                        </td>
                        <td><?php echo number_format($p['price'], 2); ?></td>
                        <td style="color:var(--latte)"><?php echo $p['date']; ?></td>
                        <td>
                            <div class="action-btns">
                                <button class="btn-sm btn-edit" onclick="openEdit(
                                    <?php echo $p['id']; ?>,
                                    '<?php echo addslashes($p['product_name']); ?>',
                                    '<?php echo addslashes($p['category']); ?>',
                                    <?php echo $p['quantity']; ?>,
                                    <?php echo $p['price']; ?>
                                )">Edit</button>
                                <button class="btn-sm btn-del" onclick="confirmDelete(<?php echo $p['id']; ?>, '<?php echo addslashes($p['product_name']); ?>')">Delete</button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (count($products) === 0): ?>
                    <tr><td colspan="7" style="text-align:center;color:var(--latte);padding:30px;">No products found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>

    <div class="modal-overlay" id="add-modal">
        <div class="modal">
            <h3>Add New Product</h3>
            <form action="add.php" method="POST">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="product_name" placeholder="e.g. Arabica Beans" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category" required>
                        <option value="" disabled selected>Select category</option>
                        <option>Coffee Beans</option>
                        <option>Brewing Equipment</option>
                        <option>Syrups</option>
                        <option>Dairy & Milk</option>
                        <option>Packaging</option>
                        <option>Other</option>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Quantity</label>
                        <input type="number" name="quantity" min="0" placeholder="0" required>
                    </div>
                    <div class="form-group">
                        <label>Price ($)</label>
                        <input type="number" name="price" step="0.01" min="0" placeholder="0.00" required>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="submit" name="add_product" class="btn btn-primary">Add Product</button>
                    <button type="button" class="btn btn-ghost" onclick="closeModal('add-modal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="edit-modal">
        <div class="modal">
            <h3>Edit Product</h3>
            <form action="edit.php" method="POST">
                <input type="hidden" name="product_id" id="edit-id">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" id="edit-name" name="product_name" value="" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category" id="edit-category" required>
                        <option>Coffee Beans</option>
                        <option>Brewing Equipment</option>
                        <option>Syrups</option>
                        <option>Dairy & Milk</option>
                        <option>Packaging</option>
                        <option>Other</option>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Quantity</label>
                        <input type="number" id="edit-qty" name="quantity" value="" required>
                    </div>
                    <div class="form-group">
                        <label>Price ($)</label>
                        <input type="number" id="edit-price" step="0.01" name="price" value="" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="edit_product" class="btn btn-primary">Save Changes</button>
                    <button type="button" class="btn btn-ghost" onclick="closeModal('edit-modal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="delete-modal">
        <div class="modal">
            <h3>Confirm Deletion</h3>
            <p style="color:var(--latte);font-size:14px;line-height:1.6;">
                Are you sure you want to remove <strong id="delete-name" style="color:var(--cream)"></strong> from inventory? This action cannot be undone.
            </p>
            <form action="inventory.php" method="POST">
                <input type="hidden" name="product_id" id="delete-id">
                <div class="modal-footer">
                    <button type="submit" name="delete_product" class="btn btn-danger">Yes, Delete</button>
                    <button type="button" class="btn btn-ghost" onclick="closeModal('delete-modal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

<script>
function openModal(id) {
    document.getElementById(id).classList.add('open');
}
function closeModal(id) {
    document.getElementById(id).classList.remove('open');
}

function openEdit(id, name, category, qty, price) {
    document.getElementById('edit-id').value    = id;
    document.getElementById('edit-name').value  = name;
    document.getElementById('edit-qty').value   = qty;
    document.getElementById('edit-price').value = price;
    var sel = document.getElementById('edit-category');
    for (var i = 0; i < sel.options.length; i++) {
        if (sel.options[i].value === category) { sel.selectedIndex = i; break; }
    }
    openModal('edit-modal');
}

function confirmDelete(id, name) {
    document.getElementById('delete-id').value   = id;
    document.getElementById('delete-name').textContent = name;
    openModal('delete-modal');
}

document.querySelectorAll('.modal-overlay').forEach(function(el) {
    el.addEventListener('click', function(e) {
        if (e.target === el) el.classList.remove('open');
    });
});

function ajaxSearch(query) {
    var xhr = new XMLHttpRequest();
    xhr.open('GET', 'search.php?q=' + encodeURIComponent(query), true);
    xhr.onload = function() {
        if (this.status === 200) {
            document.getElementById('search-results').innerHTML = this.responseText;
        }
    };
    xhr.send();
}
</script>

</body>
</html>
