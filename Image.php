<?php
namespace atf\core;

/**
 * File Img.class.php supports dynamic resizing of images and generation of appropriate <img> tags
 * to support multiple image resolutions.
 *
 * @package    Block
 * @copyright 2012-2017 Andrew Fisher (see www.atf.me.uk)
 * @license    http://www.atf.me.uk/licenses/wrc.html
 * @author     Andrew Fisher - see www.atf.me.uk
 */

// When traversing the file system to translate relative URLs to file names we will not go above
// the URL IMG_ROOT.  This prevents a malicious user returning files from outside the web directory
// or a virtual directory.
if (!defined('IMG_ROOT')) define( 'IMG_ROOT', '/' );

// IMG_SCRIPT gives the full url path to the script which is called to return an image.
// This script must accept two arguments:
//      img  the path to an image file
//      w    the desired width of the returned image.
if (!defined('IMG_SCRIPT')) define( 'IMG_SCRIPT', rtrim( IMG_ROOT, '/' ) . '/image.php' );

if (!defined('DEBUGGING')) define( 'DEBUGGING', false );

class Image extends AnObject
{ // The absolute URL path (no scheme, query, etc) to the image.
  private $imageUrl = null;
  
  // The absolute file-system path and filename to the image file.
  private $imageFilename = null;
  
  // The image type, using the constants (e.g. IMAGETYPE_GIF) supplied by the GD module.
  private $type = null;
  
  // The image width and height in the original image file
  private $width = null;
  private $height = 1;

  // ===============================================================================================
  // I m g -> _ _ c o n s t r u c t
  // ==============================
  // Returns an instance representing an image.
  public function __construct( $imageUrl )
  { // Starting with the current script's URL and filename (taken from $_SERVER), we traverse the
    // given URL adding and subtracting components to get the image's full URL pathname (starting
    // with /) and the corresponding filename.
    $urla = explode( '/', $_SERVER['SCRIPT_NAME'] );
    $filea = explode( '/', $_SERVER['SCRIPT_FILENAME'] );
    $imga = explode( '/', $imageUrl );
    if (DEBUGGING)
    { echo "script is "; var_dump( $urla ); echo "<br/>\n";  
      echo "file is "; var_dump( $filea ); echo "<br/>\n";  
      echo "image is "; var_dump( $imga ); echo "<br/>\n";  
    }
    // if image URL starts with a /, remove components from the end of urla and filea until urla
    // is empty.
    if (substr( $imageUrl, 0, 1 ) == '/')
    { while (count($urla) > 1)
      { $a = array_pop($urla); $b = array_pop($filea);
        if ($a != $b)
        { // We can't match the scripts filename and url all the way up to the web site root; this
          // is OK provided the given URL matches as far as this point.
          // We don't check whether the given URL actually matches, we just discard the elements
          // which should be matching.
          $urla[] = $a; $filea[] = $b;
          $imga = array_slice( $imga, count( $urla ) );
          if (DEBUGGING)
          { echo "Stuck at url "; var_dump( $urla ); echo ", file "; var_dump($filea);
            echo ", img now "; var_dump($imga); echo "<br/>\n";
          }
          break;
        }
      }
    }
    else
    { array_pop( $urla ); array_pop( $filea );
    }
    foreach ($imga as $v)
    { if ($v == '..')
      { $a = array_pop( $urla ); $b = array_pop( $filea );
        if ($a != $b)
        { // Too far up the directory tree, go back down again
          $urla[] = $a; $filea[] = $b;
        }
      }
      elseif ($v !== null && $v !== '.')
      { $urla[] = $v; $filea[] = $v;
      }
    }
    $this->imageUrl = implode( '/', $urla );
    $this->imageFilename = implode( '/', $filea );
    if (DEBUGGING) echo "Finally url {$this->imageUrl}, file {$this->imageFilename}<br/>\n";
          
    // Get height and width information from image file.  If this fails we return the
    // original filename and allow the browser to handle the problem.
    $info = @getimagesize( $this->imageFilename );
    if ($info === false) $this->type = null;
    else
    { $this->width = $info[0];
      $this->height = $info[1];
      $this->type = $info[2];
    }
    if (DEBUGGING)
    { echo "Object is "; var_dump( $this ); echo "<br/>\n";
    }
  }

  // ===============================================================================================
  // I m g -> _ _ t o S t r i n g
  // ============================
  // Returns a string representation of the object in the form of "src=xxx srcset=yyy" where xxx is
  // a default URL for the image and srcset gives a default set of versions at different widths.
  public function __toString()
  { return $this->SrcSrcSet();
  }

  public function Html( $width = null )
  { $html = Html::Tag( 'img', 'src',$this->Src($width) );
    if ($this->width > 50 && $width == null) $html->AddAttribute( 'srcset', $this->SrcSet() );
    return $html;
  }

  // ===============================================================================================
  // I m g -> S r c S r c s e t
  // ==========================
  // Returns a string  in the form of "src=xxx srcset=yyy" where xxx is
  // a default URL for the image and srcset gives a default set of versions at different widths.
  public function SrcSrcset( $width = null, $widths = null )
  { if ($this->width > 50) return "src=\"{$this->Src($width)}\" srcset=\"{$this->Srcset($widths)}\"";
    else return "src=\"{$this->Src($width)}\"";
  }

  // ===============================================================================================
  // I m g -> S r c
  // ==============
  // Returns a string giving a URL for use as the value of attribute src in an IMG html tag.  If
  // argument width is given then the URL will be to an image of exactly that width, or to the
  // original image if that is narrower.
  public function Src( $width = null )
  { return $this->UrlAtWidth( $width );
  }

  // ===============================================================================================
  // I m g -> U r l A t W i d t h
  // ============================
  private function UrlAtWidth( $width )
  { if ($width <= 0 || $width >= $this->width) return $this->imageUrl;
    return IMG_SCRIPT . "?img={$this->imageUrl}&w=$width";
  }
 
  // ===============================================================================================
  // I m g -> S r c s e t
  // ====================
  // Returns a string for use as the srcset attribute of an IMG html tag.  The attribute will
  // specify images with the range of widths specified.
  // Argument $widths can be an array of widths to be included.  The actual widths used will be
  // adjusted to be widths available in the cache: (1/sqrt(2))**n * original width.
  // Alternatively, argument $widths can be a single number: in this case the source set will
  // contain entries for the original width of the image, plus versions half, a quarter, an eighth
  // etc of the original width down to the given size.
  public function Srcset( $widths = null )
  { $srcset = "";
    if (is_array( $widths ) )
    { $okWidths = array();
      foreach ($widths as $width) $okWidths[$this->ChooseWidth($width)] = true;
      foreach ($okWidths as $width => $t)
      { if ($srcset) $srcset .= ", ";
        $srcset .= $this->UrlAtWidth( $width ) . " {$width}w";
      }
    }
    else
    { if ($widths < 1) $widths = 50;
      $w = $this->width;
      do
      { if ($srcset) $srcset .= ', ';
        $srcset .= $this->UrlAtWidth( $w ) . " {$w}w";
        $w = intval( $w / 2 );
      }
      while ($w > $widths);
    }
    return $srcset;
  }

  // ===============================================================================================
  // I m g -> C a c h e B a s e N a m e
  // ==================================
  // Returns the last component of the cache file for a given width.
  private function CacheBaseName( $width )
  { $filename = basename( $this->imageFilename );
    $i = strrpos( $filename, '.' );
    if ($i === false) return $filename . '.' . $width;
    return substr( $filename, 0, $i+1 ) . $width . substr( $filename, $i );
  }

  // ===============================================================================================
  // I m g -> C a c h e F i l e N a m e
  // ==================================
  // Returns the name of a cache file with the given width.  The cache file will be created if it
  // doesn't already exist or is out of date.
  private function CacheFileName( $width )
  { if (!$width || $width <= 0 || $this->width <= $width) return $this->imageFilename;

    // Return original file if server doesn't support its type
    if ($this->type & imagetypes() == 0) return $this->imageFilename;

    // Look for cache directory up the directory tree from the image file
    if (defined( 'IMG_CACHEDIR' ))
    { $cacheDir = IMG_CACHEDIR;
      $cachePath = dirname( $this->imageUrl );
    }
    else
    { $a = dirname( $this->imageFilename );
      $cachePath = '';
      $cacheDir = null;
      do
      { $cacheDir = $a . '/cache';
        if (file_exists( $cacheDir ) && is_dir( $cacheDir ) && is_writable( $cacheDir )) break;
        $cachePath = basename( $a ) . '/' . $cachePath;
        $a = dirname( $a );
       // echo "a is now $a, preg_match is "; $b = preg_match( "#/[^/]*/#", $a ); var_dump( $b ); echo "<br/>\n";
        $cacheDir = null;
      } while (preg_match( "#/[^/]*/#", $a ));
    }

    // If no writeable cache directory found, return original file
    if (!$cacheDir || !file_exists($cacheDir) || !is_dir($cacheDir) || !is_writable($cacheDir))
      return $this->imageFilename;

    // If directory to contain cache file does not yet exist, we attempt to create it
    $cachePathArray = explode( '/', $cachePath );
    array_pop( $cachePathArray );
    foreach ($cachePathArray as $n)
    { if ($n == '') continue;
      $cacheDir .= '/' . $n;
   //   echo "Making directory $cacheDir<br/>\n";
      if (!file_exists( $cacheDir ))
      { if (!mkdir( $cacheDir )) return $this->imageFilename;
      }
      if (!is_dir( $cacheDir )) return $this->imageFilename;
    }
    $cacheFilename = $cacheDir . '/' . $this->CacheBaseName( $width );
    
    // If the cache file doesn't exist, or it exists but is older than the original image file,
    // create a new cache file.
    if (!file_exists($cacheFilename) || filemtime($cacheFilename) <= filemtime($this->imageFilename))
    { // Unless there are at least 12 bytes / pixel of free memory available, don't attempt to create
      // a cache file; just return the original file.
      $height = (int) ($this->height * $width / $this->width);
      $memoryLimit = ini_get( 'memory_limit' );
      if (substr( $memoryLimit, -1 ) == 'K') $memoryLimit = floatval( $memoryLimit ) * 1024;
      elseif (substr( $memoryLimit, -1 ) == 'M')
        $memoryLimit = floatval( $memoryLimit ) * 1024 * 1024;
      elseif (substr( $memoryLimit, -1 ) == 'G')
        $memoryLimit = floatval( $memoryLimit ) * 1024 * 1024 * 1024;
      else $memoryLimit = floatval( $memoryLimit );
      if ( 6*$this->width*$this->height + 6*$width*$height > $memoryLimit-memory_get_usage() )
      { error_log( "Insufficient memory to reduce {$this->imageUrl} to $width x $height (increase memory_limit by " .
                   (6*$this->width*$this->height + 6*$width*$height - $memoryLimit + memory_get_usage()) . ")" );
        return $this->imageFilename;
      }

      // Create resampled image and save in cache directory
      $before = memory_get_usage();
      if ($this->type == IMAGETYPE_GIF)      $image = imagecreatefromgif( $this->imageFilename );
      elseif ($this->type == IMAGETYPE_JPEG)  $image = imagecreatefromjpeg( $this->imageFilename );
      elseif ($this->type == IMAGETYPE_PNG)  $image = imagecreatefrompng( $this->imageFilename );
      elseif ($this->type == IMAGETYPE_WBMP) $image = imagecreatefromwbmp( $this->imageFilename );
      elseif ($this->type == IMAGETYPE_XPM)  $image = imagecreatefromxpm( $this->imageFilename );
      else return $this->imageFilename; // If type unknown, return original
      $halfdone = memory_get_usage();
      // error_log( "To create image, " . ($halfdone-$before)/$this->width/$this->height . "bytes/pixel" );
      $newImage = imagecreatetruecolor( $width, $height );
      $ok = false;
      if ($image && $newImage && imagecopyresampled( $newImage, $image, 0, 0, 0, 0, $width, $height,
                                                                      $this->width, $this->height ))
      { // echo "Writing $cacheFilename<br/>\n";
        $tempFilename = $cacheFilename . '.tmp';
        if ($this->type == IMAGETYPE_GIF)      $ok = imagegif( $newImage, $tempFilename );
        elseif ($this->type == IMAGETYPE_JPEG)  $ok = imagejpeg( $newImage, $tempFilename );
        elseif ($this->type == IMAGETYPE_PNG)  $ok = imagepng( $newImage, $tempFilename );
        elseif ($this->type == IMAGETYPE_WBMP) $ok = imagewbmp( $newImage, $tempFilename );
        elseif ($this->type == IMAGETYPE_XPM)  $ok = imagexpm( $newImage, $tempFilename );
        if ($ok) $ok = rename( $tempFilename, $cacheFilename );
      }
      imagedestroy( $image );
      imagedestroy( $newImage );
      if (!$ok) return $this->imageFilename;
    }
    $imageFileSize = filesize( $this->imageFilename );
    $cacheFileSize = filesize( $cacheFilename );
    if ($cacheFileSize > 0 && $cacheFileSize < $imageFileSize) return $cacheFilename;
    return $this->imageFilename;
  }

  
  // ===============================================================================================
  // I m g -> C h o o s e W i d t h
  // ==============================
  // Returns the width which will actually be returned when a particular width is requested.
  // This is necessary because we provide only a small set of cached files to avoid using too much
  // disc space and CPU resource.
  private function ChooseWidth( $width )
  { $t = $this->width;
    $imgWidth = $t;
    while ($t >= $width && $t >= 1)
    { $imgWidth = $t;
      $t = round( $t * 0.707106 );
    }
    return $imgWidth;
  }


  // ===============================================================================================
  // I m g -> W r I m a g e D a t a
  // ==============================
  // Returns the image data for a particular width.
  private function WrImageData( $width )
  { $contentType = image_type_to_mime_type( $this->type );
    if (!file_exists( $this->imageFilename ))
    { header("HTTP/1.0 404 Not Found");
      return;
    }
    $lastModified = filemtime( $this->imageFilename );
    header( "Cache-Control: public, max-age=432000" ); // 432000 seconds is 5 days
    //check if page has changed. If not, send 304 and exit
    if (@strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE']) >= $lastModified)
    { header("HTTP/1.1 304 Not Modified");
      exit;
    }
    header( "Last-Modified: " . gmdate( "D, d M Y H:i:s", $lastModified ) . " GMT" );
    header( "Content-type: $contentType" );
    $fileToSend = $this->CacheFilename( $width );
    readfile( $fileToSend );
  }

  // ===============================================================================================
  // I m g :: W r i t e I m a g e D a t a
  // ====================================
  // Class method which delivers image data, together with suitable headers, for an image file
  // (specified by URL) at a given width.
  public static function WriteImageData( $url, $width )
  { $img = new Image( $url );
    $newWidth = $img->ChooseWidth( $width );
    $img->WrImageData( $newWidth );
  }
}
?>
