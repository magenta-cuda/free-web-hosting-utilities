# free-web-hosting-utilities

These are tools for use with Free Web Hosting Area (FWHA) websites; FWHA is a very basic and has some challenging quirks.

Files on the website may be created and owned by the server or created by FTP and owned by the FTP user. This is a problem as the server does not have write access to files owned by the FTP user and vice versa. FWHA has a tool to change the ownership of all files to the FTP user. That seems backwards to me as the files in the website should be owned by the server so the server has write access to all the files in the website. Since, only the superuser can change the ownership of a file this is a problem. A workaround is to have the server copy the files as the copied files will be owned by the server. See deep_copy.php.
