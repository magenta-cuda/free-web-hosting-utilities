# free-web-hosting-utilities

## Free Web Hosting Area

These are tools for use with **Free Web Hosting Area (FWHA)** websites; FWHA is very basic and has some challenging features. But, it will adequately and reliably serve WordPress webpages if you know what to do.

### The File Permission Problem

Files on the website may be created and owned by the server or created by FTP and owned by the FTP user. This is a problem as the server does not have write access to files owned by the FTP user and vice versa. FWHA has a tool to change the ownership of all files to the FTP user. That seems backwards to me as the files in the website should be owned by the server so the server has write access to all the files in the website. Since, only the superuser can change the ownership of a file this is a problem. A workaround is to have the server copy the files as the copied files will be owned by the server. So, upload the files using FTP to a temporary area then use the server to copy the files to the real location. See **deep_copy.php**.

### Debugging without xDebug

Of course, FWHA does not support xDebug so debugging has to done by inserting print statments. However, you cannot use error_log() because error_log() sends its output to the PHP error_log file which lives in a restricted area and is not accessible. (*File(/var/log/php-fpm/m-cuda.eu5.org.84.lg) is not within the allowed path(s)*) Further FWHA's PHP ignores ini_set('error_log') and cannot be used to change its location. However, you can use file_put_contents('.../wp-content/err-log.php', 'your error message', FILE_APPEND) to log error messages to a file. The reason the file has a .php extension is if it had a .log extension then the file would be readable by anybody. With the .php extension the HTTP server would process it as a PHP file instead of just returning the raw contents. The first line of the file should be "<?php die('Illegal access'); ?>". Another PHP program can read the file and return the raw contents to the browser. See **file_get_contents.php** and **file_put_contents.php**. Alternatively, you can use .htacess to block access to .log files. But, that will only work on Apache2 servers. If you don't care if your log file is publicly readable then none of this is necessary.

