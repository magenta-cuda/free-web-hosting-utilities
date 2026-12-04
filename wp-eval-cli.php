<?php
# This is an alternative to wp-eval.php. Unfortunately, using wp-eval.php was very frustrating.
# wp-eval.php uses both FTP and curl. FTP on a "Free Web Hosting Area" website is extremely slow.
# Furthermore, both FTP and curl needs to be configured for the specific web host. It takes a lot
# of time and effort to configure FTP and curl.
#
# wp-eval-cli.php/wp-eval-srv.php only uses HTTP and requires no configuration. Just upload these
# files to your wp-content directory on your server. Logged in and run:
#
#     https:your-web-host/wp-content/wp-eval-cli.php
#
# The file mc-cmd.php is the same as in wp-eval.php. Edit this file and use this web page to
# upload and run this file.
?>
<html>
<body>
Edit the file 'mc-cmd.php' then Upload and Run it.
<form action="/wp-content/wp-eval-srv.php" method="post" enctype="multipart/form-data">
    <input type="file" name="mc-cmd.php">
    <button type="submit">Upload and Run</button>
</form>
</body>
</html>
