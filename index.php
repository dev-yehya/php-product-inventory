<?php
session_start();

// Determine the allowed categories
$categories = ['Electronics', 'Books', 'Clothing', 'Home', 'Other'];

// Initialize products in session ,create two products
if (!isset($_SESSION['products'])) {
    $_SESSION['products'] = [
        [
            'id' => 1,
            'name' => 'Wireless Mouse',
            'description' => 'Comfortable wireless mouse with long battery life.',
            'price' => 19.99,
            'category' => 'Electronics'
        ],
        [
            'id' => 2,
            'name' => 'PHP Cookbook',
            'description' => 'A practical guide to PHP programming.',
            'price' => 29.5,
            'category' => 'Books'
        ],
    ];
}

// local reference
$products = &$_SESSION['products'];

// المصفوفة الي حتحتوي على المتغيرات الي حاستقبلهم من المستخدم 
$submittedData = [
    'name' => '',
    'description' => '',
    'price' => '',
    'category' => ''
];

// errors container
$errors = [];

//Sanitize inputs رح ننظف المدخلات الي دخلها المستخدم 
function test_input($data): string
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);

    return $data;
}

// Check if form submitted 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // store inputs in the variables
    $submittedData['name'] = isset($_POST['name']) ? test_input($_POST['name']) : '';
    $submittedData['description'] = isset($_POST['description']) ? test_input($_POST['description']) : '';
    $submittedData['price'] = isset($_POST['price']) ? test_input($_POST['price']) : '';
    $submittedData['category'] = isset($_POST['category']) ? test_input($_POST['category']) : '';

    // Validation rules

    // name: required, min 2, max 150
    if ($submittedData['name'] === '') {
        $errors['name'] = 'Product name is required.';
    } elseif (mb_strlen($submittedData['name']) < 2) {
        $errors['name'] = 'Product name must be at least 2 characters.';
    } elseif (mb_strlen($submittedData['name']) > 150) {
        $errors['name'] = 'Product name must be at most 150 characters.';
    }

    // description: optional but if present, limit length
    if ($submittedData['description'] !== '' && mb_strlen($submittedData['description']) > 1000) {
        $errors['description'] = 'Description must be at most 1000 characters.';
    }

    // price: required, must be numeric and > 0
    if ($submittedData['price'] === '') {
        $errors['price'] = 'Price is required.';
    } else {
        // normalize price -> convert comma to dot
        $normalizedPrice = str_replace(',', '.', $submittedData['price']);
        if (!is_numeric($normalizedPrice)) {
            $errors['price'] = 'Price must be a valid number (e.g. 10.99).';
        } else {
            $normalizedPrice = (float)$normalizedPrice;
            if ($normalizedPrice <= 0) {
                $errors['price'] = 'Price must be greater than zero.';
            } else {
                // store normalized numeric value back for processing
                $submittedData['price'] = $normalizedPrice;
            }
        }
    }

    // category: required and must be one of allowed categories
    if ($submittedData['category'] === '') {
        $errors['category'] = 'Category is required.';
    } elseif (!in_array($submittedData['category'], $categories, true)) {
        $errors['category'] = 'Selected category is invalid.';
    }

    // If no errors => add product
    if (empty($errors)) {
        // generate unique id: max id + 1
        $maxId = 0;
        foreach ($products as $p) {
            if (isset($p['id']) && is_numeric($p['id']) && $p['id'] > $maxId) {
                $maxId = (int)$p['id'];
            }
        }
        $newId = $maxId + 1;

        $newProduct = [
            'id' => $newId,
            'name' => $submittedData['name'],
            'description' => $submittedData['description'],
            'price' => (float)$submittedData['price'],
            'category' => $submittedData['category']
        ];
        $products[] = $newProduct;

        // set flash success in session
        $_SESSION['flash_success'] = "Product \"" . $newProduct['name'] . "\" added successfully.";

        // Clear the $submittedData variable to reset the form.
        $submittedData = [
            'name' => '',
            'description' => '',
            'price' => '',
            'category' => ''
        ];

        // redirect to the same page 
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Read and clear flash success 
$flashSuccess = null;
if (isset($_SESSION['flash_success'])) {
    $flashSuccess = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Products Manager</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap 5 CDN  -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        body {
            padding-top: 40px;
        }

        .table-wrap {
            max-height: 420px;
            overflow: auto;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="row mb-4">
            <div class="col">
                <h1 class="h3">Products Manager</h1>
                <p class="text-muted">Add products, validate input, and display the list.</p>
            </div>
        </div>

        <!-- Flash success -->
        <?php if ($flashSuccess): ?>
            <div class="row">
                <div class="col">
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= $flashSuccess ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- General error alert  -->
        <?php if (!empty($errors)): ?>
            <div class="row">
                <div class="col">
                    <div class="alert alert-danger" role="alert">
                        Please fix the errors below and try again.
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Add Product Form -->
            <div class="col-lg-5">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title">Add New Product</h5>
                        <form method="post" novalidate>
                            <!-- Name -->
                            <div class="mb-3">
                                <label for="name" class="form-label">Product Name <span class="text-danger">*</span></label>
                                <input
                                    type="text"
                                    id="name"
                                    name="name"
                                    class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                                    value="<?= $submittedData['name'] ?>"
                                    maxlength="150"
                                    required>
                                <?php if (isset($errors['name'])): ?>
                                    <div class="invalid-feedback">
                                        <?= $errors['name'] ?>
                                    </div>
                                <?php else: ?>
                                    <div class="form-text">Please Enter Between 2 and 150 characters.</div>
                                <?php endif; ?>
                            </div>

                            <!-- Description -->
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea
                                    id="description"
                                    name="description"
                                    rows="4"
                                    class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                                    maxlength="1000"><?= $submittedData['description'] ?></textarea>
                                <?php if (isset($errors['description'])): ?>
                                    <div class="invalid-feedback">
                                        <?= $errors['description'] ?>
                                    </div>
                                <?php else: ?>
                                    <div class="form-text">Optional. Up to 1000 characters.</div>
                                <?php endif; ?>
                            </div>

                            <!-- Price -->
                            <div class="mb-3">
                                <label for="price" class="form-label">Price <span class="text-danger">*</span></label>
                                <input
                                    type="text"
                                    id="price"
                                    name="price"
                                    class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>"
                                    value="<?= $submittedData['price'] ?>"
                                    required>
                                <?php if (isset($errors['price'])): ?>
                                    <div class="invalid-feedback">
                                        <?= $errors['price'] ?>
                                    </div>
                                <?php else: ?>
                                    <div class="form-text">Numeric value, dot or comma accepted as decimal separator.</div>
                                <?php endif; ?>
                            </div>

                            <!-- Category -->
                            <div class="mb-3">
                                <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                                <select
                                    id="category"
                                    name="category"
                                    class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>"
                                    required>
                                    <option value="">-- Choose category --</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat ?>" <?= ($submittedData['category'] === $cat) ? 'selected' : '' ?>>
                                            <?= $cat ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['category'])): ?>
                                    <div class="invalid-feedback">
                                        <?= $errors['category'] ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">Add Product</button>
                                <button type="reset" class="btn btn-outline-secondary" onclick="window.location='<?= $_SERVER['PHP_SELF'] ?>'">Reset</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Product List -->
            <div class="col-lg-7">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title">Product List (<?= count($products) ?>)</h5>
                        <div class="table-wrap">
                            <table class="table table-striped table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:60px">ID</th>
                                        <th>Name</th>
                                        <th>Description</th>
                                        <th style="width:120px">Category</th>
                                        <th style="width:120px" class="text-end">Price</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($products)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No products yet.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($products as $p): ?>
                                            <tr>
                                                <td><?= $p['id'] ?></td>
                                                <td><?= $p['name'] ?></td>
                                                <td><?= nl2br($p['description']) ?></td>
                                                <td><?= $p['category'] ?></td>
                                                <td class="text-end">$<?= number_format((float)$p['price'], 2) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>