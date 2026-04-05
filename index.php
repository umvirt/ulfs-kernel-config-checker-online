<?php
//include configuration file
include 'config/config.php';

//print main header
echo "<h1>UmVirt Linux kernel configuration checker</h1>";

//current checks set
$set=@$_REQUEST['set'];
//current file to check
$file=@$_REQUEST['file'];

//Upload handler
if(@$_FILES['userfile']['tmp_name'])
{
    $file=$_FILES['userfile']['tmp_name'];
}

//if file to check is not defined
if (!$file)
{
    //Print welcome text and text for upload form
    echo "<p>This is easy to use web-service to check Linux kernels configuration online. ";
    echo "No sophisticated tools and configuration is needed. ";
    echo "All is needed is web-browser. Some lightweight terminal web-browsers can be used.</p>";
    echo "<p>It's kind of quality check tool aimed to provide better experience for end-users.</p>";
    echo "<p>Just select a checks set and upload a kernel config file to continue...</p>";
}else{
    //Print text for upload form
    echo "Check another  config file:";
}

//Check set select field generation

//temporary string variable to store 'option' tags
$s="";
//counter
$c=0;

//process each set
foreach($config['sets'] as $z)
{
    //reset 'select' text for an 'option'
    $selected="";
    //only if current set is first
    if($c==0)
    {
        //mark it as selected
        $selected="selected";
    }
    //create 'option' element
    $s.= "<option value=$z>$z</option>";
}
//create 'select' element
$setselect="<select name=set>$s</select>";

//Upload form

?>
<p>
    <form enctype="multipart/form-data" method="POST">
        File: <input name="userfile" type="file" /><br>
        Checks set: <?php echo $setselect;?><br/>
        <input type="submit" value="Send config File" /><br/>
    </form>
</p>
<?php

$maxfilesize=ini_get('upload_max_filesize');
$maxpostsize=ini_get('post_max_size');
//Print debug information
echo '<!--Upload limits: '.$maxfilesize.'/'.$maxpostsize.' (max file size/max post size)-->';

//if file to check is not defined
if (!$file)
{
    //just stop script execution
    exit;
//if file to check is defined
}else{
    //print information about file
    echo "<h2>Checked file</h2>";
    echo "Name: ".@$_FILES['userfile']['name']."<br/>";
    echo "Size: ".@$_FILES['userfile']['size']." bytes <br/>";
    echo "MD5 checksum: ".md5($_FILES['userfile']['tmp_name'])."<br/>";
    //print information about current checks set
    echo "<h2>Checks set</h2>";
    echo "Code: ".$set."<br/>";
}

//compose checks set file path
$setfile='checks/'.$set.'.json';

//Get data from file to check

//create config variables to chek key-value array
$vars=array();
//get associative array from JSON-file
$x=json_decode(file_get_contents($setfile),true);
//get lines array from file to check
$lc=File($file);
//process each line from file to check
foreach($lc as $line_)
{
    //get trimed value for line to drop spaces and new line character (/n)
    $line=trim($line_);
    //if line condain data
    if(strlen($line)>0)
    {
        //if line is not commented (first char is not #)
        if($line[0]!='#')
        {
            //split line with '=' character
            $row=explode('=',$line);
            //if first array element contain 'CONFIG_' text
            if(substr($row[0],0,7)=='CONFIG_')
            {
                //if second element is start with '"'
                if($row[1][0]=='"')
                {
                    //extract value from quotes
                    $value=substr($row[1],1,strlen($row[1])-2);
                //if second element is start with '"'
                }else{
                    //use this value
                    $value=$row[1];
                }
                $vars[substr($row[0],7)]=$value;
            }
        }
    }
}

//Run checks

//If checks defined for current set
if(count($x['checks']))
{
    //print header
    echo '<h2>Check results</h2>';

    //process each check in file
    foreach($x['checks'] as $check)
    {
        //print header for check
        echo '<h3>'.$check['title'].'</h3>';

        //process each desired value for check
        foreach($check['values'] as $key=>$val)
        {
            //reset default value for variable check result
            $cs_=0;

            //if desired is NULL value
            if($val=='NULL')
            {
                //if value for this variable in not defined
                if(!$vars[$key])
                {
                    //mark value check passed
                    $cs_=1;
                }
            }

            //if desired is 'y' value
            if($val=='y')
            {
                //if value for this variable is 'y'
                if($vars[$key]=='y')
                {
                    //mark value check passed
                    $cs_=1;
                }
            }

            //if desired is 'm' value
            if($val=='m')
            {
                //if value for this variable is 'm'
                if($vars[$key]=='m')
                    {
                        //mark value check passed
                        $cs_=1;
                    }
            }

            //if desired is 'm/y' value
            if($val=='m/y')
            {
                //if value for this variable is 'y'
                if($vars[$key]=='y')
                {
                    //mark value check passed
                    $cs_=1;
                }
                //if value for this variable is 'm'
                if($vars[$key]=='m')
                {
                    //mark value check passed
                    $cs_=1;
                }
            }

            //if desired is string value
            if($val)
            {
                //if value for this variable is match desired string value
                if($vars[$key]==$val)
                {
                    //mark value check passed
                    $cs_=1;
                }
            }

            //check result text
            $cs=($cs_? 'OK' : 'FAIL');

            //compose row for check result
            $s=$cs.' '.$key.' '.($vars[$key]?$vars[$key]:'NULL').' '.$val;

            //if check result is true
            if($cs_){
                //just print check result row
                echo $s.'<br>';
            }else{
                //print check result row in 'br' tag
                echo '<b>'.$s.'</b><br>';
            }
        }
    }
}
