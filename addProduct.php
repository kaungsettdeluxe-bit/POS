<?php
require_once 'php_action/db_connect.php';
require_once 'includes/header.php';
if ((int) $_SESSION['userId'] !== 1) { http_response_code(403); exit('Administrator access required.'); }
?>

<ol class="breadcrumb">
  <li><a href="dashboard.php">Home</a></li>
  <li><a href="product.php">Product</a></li>
  <li class="active">Add Product</li>
</ol>

<div class="row">
  <div class="col-md-10 col-md-offset-1">
    <div class="panel panel-default">
      <div class="panel-heading"><i class="glyphicon glyphicon-plus-sign"></i> Add Product</div>
      <div class="panel-body">
        <div id="add-product-messages" aria-live="polite"></div>
        <form class="form-horizontal" id="submitProductForm" action="php_action/createProduct.php" method="POST" enctype="multipart/form-data" novalidate>
          <div class="form-group">
            <label for="productImage" class="col-sm-3 control-label">Product Image:</label>
            <div class="col-sm-8">
              <div id="kv-avatar-errors-1" class="center-block" style="display:none;"></div>
              <div class="kv-avatar center-block">
                <input type="file" class="form-control" id="productImage" name="productImage" accept=".jpg,.jpeg,.png,.gif" style="width:auto;">
              </div>
            </div>
          </div>
          <div class="form-group">
            <label for="productName" class="col-sm-3 control-label">Product Name:</label>
            <div class="col-sm-8"><input type="text" class="form-control" id="productName" name="productName" placeholder="Product Name" autocomplete="off" required></div>
          </div>
          <div class="form-group">
            <label for="barcode" class="col-sm-3 control-label">Barcode:</label>
            <div class="col-sm-8">
              <div class="input-group">
                <input type="text" class="form-control" id="barcode" name="barcode" placeholder="Scan or enter barcode" autocomplete="off" required>
                <span class="input-group-btn"><button class="btn btn-info" type="button" id="cameraScanProductBtn" title="Scan barcode with camera"><i class="glyphicon glyphicon-camera"></i> Scan</button></span>
              </div>
              <small class="text-muted">Camera access requires HTTPS or localhost.</small>
              <div id="barcodeScanFeedbackProduct" class="text-danger" role="status" style="display:none;"></div>
              <div id="cameraViewfinderProduct" style="display:none; margin-top:12px; text-align:center;">
                <div id="cameraPreviewProduct" style="width:100%; max-width:420px; margin:0 auto; border-radius:8px; overflow:hidden; border:2px solid #337ab7;"></div>
                <button class="btn btn-default btn-sm" type="button" id="stopCameraProductBtn" style="margin-top:8px;"><i class="glyphicon glyphicon-stop"></i> Stop Camera</button>
              </div>
            </div>
          </div>
          <div class="form-group">
            <label for="quantity" class="col-sm-3 control-label">Quantity:</label>
            <div class="col-sm-8"><input type="number" min="0" step="1" class="form-control" id="quantity" name="quantity" placeholder="Quantity" required></div>
          </div>
          <div class="form-group">
            <label for="rate" class="col-sm-3 control-label">Rate:</label>
            <div class="col-sm-8"><input type="number" min="0" step="any" class="form-control" id="rate" name="rate" placeholder="Rate" required></div>
          </div>
          <div class="form-group">
            <label for="brandName" class="col-sm-3 control-label">Brand Name:</label>
            <div class="col-sm-8">
              <select class="form-control" id="brandName" name="brandName" required>
                <option value="">~~SELECT~~</option>
                <?php
                $brandResult = $connect->query("SELECT brand_id, brand_name FROM brands WHERE brand_status = 1 AND brand_active = 1");
                while ($row = $brandResult->fetch_assoc()) {
                  echo '<option value="' . htmlspecialchars($row['brand_id'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($row['brand_name'], ENT_QUOTES, 'UTF-8') . '</option>';
                }
                ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label for="categoryName" class="col-sm-3 control-label">Category Name:</label>
            <div class="col-sm-8">
              <select class="form-control" id="categoryName" name="categoryName" required>
                <option value="">~~SELECT~~</option>
                <?php
                $categoryResult = $connect->query("SELECT categories_id, categories_name FROM categories WHERE categories_status = 1 AND categories_active = 1");
                while ($row = $categoryResult->fetch_assoc()) {
                  echo '<option value="' . htmlspecialchars($row['categories_id'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($row['categories_name'], ENT_QUOTES, 'UTF-8') . '</option>';
                }
                ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label for="productStatus" class="col-sm-3 control-label">Status:</label>
            <div class="col-sm-8">
              <select class="form-control" id="productStatus" name="productStatus" required>
                <option value="">~~SELECT~~</option><option value="1">Available</option><option value="2">Not Available</option>
              </select>
            </div>
          </div>
          <div class="form-group">
            <div class="col-sm-offset-3 col-sm-8">
              <a class="btn btn-default" href="product.php"><i class="glyphicon glyphicon-arrow-left"></i> Back to Products</a>
              <button type="submit" class="btn btn-primary" id="createProductBtn" data-loading-text="Saving..."><i class="glyphicon glyphicon-ok-sign"></i> Save Product</button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script src="custom/js/addProduct.js"></script>
<?php require_once 'includes/footer.php'; ?>
