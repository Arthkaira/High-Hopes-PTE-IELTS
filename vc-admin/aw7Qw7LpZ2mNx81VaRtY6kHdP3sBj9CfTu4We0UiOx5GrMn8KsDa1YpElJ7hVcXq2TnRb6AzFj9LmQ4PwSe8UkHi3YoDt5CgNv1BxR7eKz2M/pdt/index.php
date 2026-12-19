<!DOCTYPE html>
<html lang="en">

<head>
  <?php require_once '../../vc-includes/vc-hLnk.php'; ?>

  <style>
    .purchase-card {
      max-width: 500px;
      margin: 80px auto;
      border-radius: 15px;
      background: #ffffff;
      box-shadow: 0 5px 25px rgba(0, 0, 0, 0.1);
      padding: 40px 30px;
      text-align: center;
      border: 1px solid #e5e5e5;
    }

    .purchase-card h2 {
      font-size: 28px;
      font-weight: 700;
      color: #111111;
      margin-bottom: 15px;
    }

    .purchase-card p {
      font-size: 15px;
      color: #666666;
      margin-bottom: 30px;
      line-height: 1.7;
    }

    .purchase-btn {
      display: inline-block;
      background: #000000;
      color: #ffffff;
      padding: 12px 28px;
      border-radius: 8px;
      text-decoration: none;
      font-weight: 600;
      transition: 0.3s ease;
    }

    .purchase-btn:hover {
      background: #333333;
      color: #ffffff;
      text-decoration: none;
    }
  </style>
</head>

<body>
  <div class="container-scroller">

    <?php require_once '../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">

      <?php require_once '../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper">

          <div class="row">
            <div class="col-xl-12 grid-margin stretch-card flex-column">
              <h5 class="mb-2 text-titlecase mb-4">
                Ai Automation Premium Products
              </h5>
            </div>
          </div>

          <!-- Purchase Card Start -->
          <div class="purchase-card">
            <h2>Premium Access Required</h2>

            <p>
              You have not purchased this AI Automation Premium Product yet.
              Unlock advanced AI tools, automations, premium resources,
              and complete access by purchasing the product now.
            </p>

            <a href="#" class="purchase-btn">
              Click Here to Purchase
            </a>
          </div>
          <!-- Purchase Card End -->

        </div>

        <?php require_once '../../vc-includes/vc-f.php'; ?>

      </div>
    </div>
  </div>

  <?php require_once '../../vc-includes/vc-fLnk.php'; ?>

</body>

</html>