<!DOCTYPE html>
<html>
<head>
  <title>📷 Scan QR Akta</title>
  <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
</head>
<body>
  <h2>📷 Scan QR Code Akta Notaris</h2>
  <div id="reader" style="width:300px"></div>
  <form id="qrForm" method="POST" action="decrypt.php">
      <input type="hidden" name="qrdata" id="qrdata">
  </form>

  <script>
    function onScanSuccess(decodedText, decodedResult) {
      // Kirim ke PHP
      document.getElementById("qrdata").value = decodedText;
      document.getElementById("qrForm").submit();
      html5QrcodeScanner.clear();
    }

    const html5QrcodeScanner = new Html5QrcodeScanner("reader", {
        fps: 10,
        qrbox: 250
    });
    html5QrcodeScanner.render(onScanSuccess);
  </script>
</body>
</html>
