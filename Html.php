<?php
namespace atf\core;

/**
 * File Html.class.php defines the Html class
 *
 * @package    Block
 * @copyright  2009-2017 Andrew Fisher (see www.atf.me.uk)
 * @license    http://www.atf.me.uk/licenses/wrc.html
 * @author     Andrew Fisher - see www.atf.me.uk
 */

/** Object representing a fragment of HTML.
 *
 * Objects of this class have methods for adding attributes and contents, while when coerced to a
 * string they will be correct and indented HTML with suitable escaping applied automatically.
 */
class Html extends AnObject
{
  /** @var string[]|null array of attribute values, indexed by attribute names.  The values may be
   *            surrounded by quotes and/or escaped internally when the Html is converted to a
   *            string.
   */
  private $attr = null;
  /** @var string the tag of the HTML element represented by this object.  May be an empty string,
   *            in which case the object represents a sequence of HTML fragments represented by the
   *            $children array.
   */
  private $tag = '';
  /** @var (Html|string)[] array of children giving the contents of the given tag, lying between its
   *            opening and closing tags.
   */
  private $children = null;

  /** Create an empty Html object node with neither attributes nor content.
   * @param string $tag the tag name of the node to be created, or the empty string for a Sequence
   *           node.
   */
  private function __construct( $tag )
  {
    assert( is_string( $tag ) );
    assert( func_num_args() == 1 );
    $this->tag = $tag;
  }

  /** Converts a string containing HTML code to a Raw Html object.
   *
   * Where the caller is uncertain about the representation of a fragment of HTML (it may be an Html
   * object or a string) this method can be used to coerce to an Html object.  The obverse operation
   * can be achieved simply by using the (string) operator.
   *
   * @param string|Html the string to be converted.  If the argument is an Html node it will be
   *           returned unchanged.
   */
  static public function raw( $s )
  {
    if ($s instanceof Html) return $s;
    assert( is_string( $s ) );
    $node = new Html( '' );
    $node->children = array( $s );
    return $node;
  }

  // =====================================================================================
  // H t m l :: S e q u e n c e
  // ==========================
  // Creates an HTML node containing a sequence of nodes given as arguments.  The
  // containing node has no tag.
  static public function sequence()
  {
    $html = new Html( '' );
    for ($i = 0; $i < func_num_args(); $i++) $html->add( func_get_arg($i) );
    return $html;
  }

    /** Returns an Html object with the given tag.
     *
     * @param string $tag the tag name (e.g. 'div', 'table', 'p' etc) of the desired HTML object
     * (optional).
     * Additional arguments can specify unlimited numbers of attributes, followed by unlimited items
     * of content.
     *
     * If the first argument is a string, this creates an Html node for a tag of that name; subsequent
     * arguments are treated as follows:
     * - a pair of string arguments are treated as an attribute-value pair to be added to the initial
     *   node
     * - an Html object is treated as a node to be added to the node contents
     * - an unpaired string or any string that follows the first Html object is treated as text to be
     *   added to the node contents (with embedded HTML escaped, e.g. "<" will be included as "&lt;").
     *
     * If raw HTML is to be included without escaping special characters, it should be passed as an
     * Html object as returned by Html::Raw().
     *
     * If the first argument is missing or not a string then a Sequence node will be created.  This
     * does not correspond to an HTML node and cannot have any attributes; it might be considered as
     * similar to a DocumentFragment node in the DOM world.  All arguments will be included in the
     * sequence, with any string arguments being escaped as above.
     *
     * Note that text to be added will be escaped to prevent its being interpreted as HTML code.
     * echo Html::Tag( 'p', 'class','fred', 'Hello <span>World</span>' );
     * would output "<p class=fred>Hello &lt;span>World&lt;/span></p>"
     *
     * whereas echo Html::Tag( 'p', 'class','fred', 'Hello ', Html::Tag( 'span', 'World' ) );
     * would output "<p class=fred>Hello <span>World</span>".
     */
    static public function tag( $tag = '' )
    {
        $attributesEnded = true;
        $i = 0; // Position of first argument after $tag (which may not be present)
        if (is_string( $tag ))
        { $html = new Html( $tag );
            if ($tag > '') $attributesEnded = false;
            $i = 1;
        }
        else $html = new Html( '' );

        for (; $i < func_num_args(); $i += 1) {
          $attributeName = func_get_arg($i);
            if (++$i >= func_num_args()) {
                $attributeValue = null;
                $attributesEnded = true;
            }
            else $attributeValue = func_get_arg($i);
            if (!is_string($attributeName) ||
                is_a( $attributeValue, "atf\core\Html" )) $attributesEnded = true;
            if ($attributesEnded) $html->add( $attributeName, $attributeValue );
            else $html->addAttribute( $attributeName, $attributeValue );
        }
        return $html;
    }

  // =====================================================================================
  // H t m l :: T e x t
  // ==================
  // Creates an HTML node containing a string of text.
  //
  // $s the string to be included.  If the string contains any characters with special
  //           meaning in HTML, they will be escaped.  Thus:
  //           echo $html->text( "y < x & x = 2" );
  //           would output "y &lt; x &amp; x = 2".
  static public function text( $s )
  {
    return Html::Raw( str_replace( "\n", "<br/>\n", htmlspecialchars( $s ) ) );
  }

  // =====================================================================================
  // H t m l . _ _ t o S t r i n g
  // =============================
  // Return the node and its contents as a string.  This method is called
  // implicitly when an HTML object is used in a context (such as "echo")
  // requiring a string.
  public function __toString()
  {
    try { return $this->toHtml( 0 ); }
    catch (Exception $e)
    { echo "Caught exception {$e->getMessage()} from line {$e->getLine()} of {$e->getFile()}<br/>\n";
      return "help";
    }
  }

  /** Add one or more children to this node.
   *
   * The children may be given as arguments or a single array argument can specify multiple
   * children.
   *
   * Note that if you wish to add a string of raw HTML to the node you must use Html::Raw before
   * passing it to this method.
   *
   * For example: `$p = Html::Tag('p'); echo $p->add( '<b>Hello</b>' );` will output `<p>&lt;b>Hello&lt;/b></p>`
   * whereas `$p = Html::Tag('p'); echo $p->add( Html::Raw('<b>Hello</b>') );` will output `<p><b>Hello</b></p>`
   *
   * @param Html|array|string|null $child  an Html node to be appended to the contents of this node.
   *           If an array is given then its elements will be added to the contents of this node.
   *           If a string is given then it will be converted to a Text node before being added.
   *           Additional parameters will be added in the same way as the first.
   * @return self This node will have additional child nodes on return.
   */
  public function add( $child )
  {
    if (!$this->children) $this->children = array();
    for ($i = 0; $i < func_num_args(); $i++)
    { $child = func_get_arg( $i );
      if ($child === null) continue;
      elseif (is_numeric( $child )) $this->children[] = (string) $child;
      elseif (is_array( $child )) // Argument is an array... add the elements one at a time
        foreach ($child as $c) $this->add( $c );
      elseif ($child instanceOf Html) {
        if ($child->tag) $this->children[] = $child;
        elseif ($child->children != null)
          foreach ($child->children as $c) $this->children[] = $c;
      } else {
        if (!is_string( $child )) $child = (string) $child;
        $this->children[] = str_replace( "\n", "<br/>\n", htmlspecialchars( $child ) );
      }
    }
    return $this;
  }

  /** Add one or more children after a given child of this node.
   *
   * The children may be given as arguments or a single array argument can specify multiple
   * children.
   *
   * Note that if you wish to add a string of raw HTML to the node you must use Html::Raw before
   * passing it to this method.
   *
   * For example: `$p = Html::Tag('p', 'Goodbye'); echo $p->addAfter( 0, '<b>Hello</b>' );`
   * will output `<p>&lt;b>Hello&lt;/b>Goodbye</p>`
   * whereas `$p = Html::Tag('p','Goodbye'); echo $p->addAfter( 0, Html::Raw('<b>Hello</b>') );`
   * will output `<p><b>Hello</b>Goodbye</p>`
   *
   * @param int|Html $position  the position where the additional child(ren) are to be added.
   *           If $position is an integer the additional children will be added after
   *           the $position'th existing child.  $Position should be zero to insert before
   *           all existing children.
   *           If $position is a Html object which is already a direct child of the current code
   *           then the additional children will be added after that child.
   * @param Html|array|string|null $child  an Html node to be appended to the contents of this node.
   *           If an array is given then its elements will be added to the contents of this node,
   *           maintaining the order of its elements.
   *           If a string is given then it will be converted to a Text node before being added.
   *           Additional parameters will be added in the same way as the first.
   * @return self This node will have additional child nodes on return.
   */
  public function addAfter( $position, $child )
  {
    if (!$this->children) $this->children = array();
    for ($i = 1; $i < func_num_args(); $i++)
    { $child = func_get_arg( $i );
      if (!$child) continue;
      if (is_array( $child )) {
        // Argument is an array... add all the elements
        array_splice( $this->children, $position, 0, $child );
        $position += count( $child );
      } elseif ($child instanceOf Html) {
        if ($child->tag) {
          // Argument is an Html object (but not a sequence) so just add it
          // in to the array of children.
          array_splice( $this->children, $position, 0, [$child] );
          $position++;
        } else {
          // Argument is an Html Sequence... add all it's elements
          // (but avoid adding a null in case child has no children array)
          if ($child->children) {
            array_splice( $this->children, $position, 0, $child->children );
            $position += count( $child->children );
          }
        }
      } else {
        if (!is_string( $child )) $child = (string) $child;
        array_splice( $this->children, $position++, 0,
                     str_replace( "\n", "<br/>\n", htmlspecialchars( $child ) ) );
      }
    }
    return $this;
  }

  // =====================================================================================
  // H t m l -> A d d A t t r i b u t e
  // ==================================
  // Add one or more attributes to this node; this may also alter existing
  // attributes.  Each attribute is specified by two arguments: the first giving
  // the attribute name and the second giving the attribute value.
  public function addAttribute()
  {
    assert( $this->tag != '' );
    if ($this->attr === null) $this->attr = array();
    for ($i = 0; $i < func_num_args(); $i += 1)
    { $attributeName = func_get_arg($i++);
      assert( preg_match( "/^[a-z-]+$/", $attributeName ), $attributeName );
      $attributeValue = $i >= func_num_args() ? null : func_get_arg($i);
      $this->attr[$attributeName] = $attributeValue === null ? null :
                                   (string) $attributeValue;
    }
    return $this;
  }

  /** Construct an HTML node and add it to the contents of the current node.
   *
   */
  public function addTag( $tag )
  {
    $html = call_user_func_array( __NAMESPACE__ . '\Html::Tag', func_get_args() );
    $this->add( $html );
    return $this;
  }

  /** Construct an HTML node and add it to the contents of the current node.
   *
   */
  public function addTagAfter( $position, $tag )
  { $args = func_get_args();
    array_shift( $args );
    $html = call_user_func_array( array(__NAMESPACE__ . '\Html', 'tag'), $args );
    $this->addAfter( $position, $html );
    return $this;
  }

  /** Return number of children of this node
   * @return int the number of children
   */
  public function childCount()
  {
    if ($this->children == null) return 0;
    return count( $this->children );
  }

  // ===============================================================================================
  // H t m l -> m y D e b u g S t r i n g
  // ====================================
  public function myDebugString()
  {
    $s = "Html( tag:{$this->tag}, attributes:" . DebugValue($this->attr) . ", " .
          count($this->children) . " children<br/>\n";
    return $s;
  }

  public function isEmpty() {
    return $this->tag == '' && !$this->children;
  }

  /** Return the last of this node's children, or null if it has none.
   *
   */
  public function lastChild()
  {
    if (!$this->children) return null;
    return $this->children[ count($this->children)-1 ];
  }

  // =====================================================================================
  // H t m l -> t o H t m l
  // ======================
  // Return the node and its contents as a string laid out as indented HTML.
  // $indent gives the desired indentation level.  This is the number of spaces which may
  //           be assumed to appear at the start of the line before this nodes's opening
  //           tag.  If the HTML for this node extends over more than one line then this
  //           number of spaces should be prepended to the second and subsequent lines,
  //           plus any additional spaces required to indent the tag contents relative to
  //           the opening and closing tags.
  public function toHtml( $indent = 0 )
  {
    $maxWidth = 100;
    $lineLength = $indent;
    $multiLine = false;
    // echo "Entering toHtml( $indent ) with tag {$this->tag}<br/>\n";
    // Construct the opening tag (if any)
    if ($this->tag)
    { $s = "<{$this->tag}";
      $lineLength += strlen( $s );
      $childIndent = $lineLength;
      if ($this->attr !== null)
        foreach ($this->attr as $a => $v)
        { if ($v === '' || $v === null) $attr = " $a";
          elseif (strpos($v,"'") !== false) $attr = " $a=\"" . htmlspecialchars($v) . '"';
          elseif (strpbrk( $v, ' "=`' ) !== false)
             $attr = " $a='" . htmlspecialchars($v, ENT_NOQUOTES) . "'";
          // Finally, no need to quote attribute if it has no space, ', ", ` or = (< and > must also
          // be quoted, but we translate them to html entities instead).
          else $attr = " $a=" . htmlspecialchars($v);
          $lineLength += strlen( $attr );
          if ($lineLength > $maxWidth)
          { $multiLine = true;
            $s .= "\n" . str_repeat( ' ', $childIndent );
            $lineLength = $childIndent + strlen( $attr );
          }
          $s .= $attr;
        }
      $s .= '>';
      // Certain (void) elements must not have any contents and therefore do not require a closing
      // tag in HTML5
      if ($this->tag == 'area' || $this->tag == 'base' || $this->tag == 'br' ||
          $this->tag == 'col' || $this->tag == 'command' || $this->tag == 'embed' ||
          $this->tag == 'hr' || $this->tag == 'img' || $this->tag == 'input' ||
          $this->tag == 'keygen' || $this->tag == 'link' || $this->tag == 'meta' ||
          $this->tag == 'param' || $this->tag == 'source' ||
          $this->tag == 'track' || $this->tag == 'wbr')
      { assert( !$this->children, $this->tag . ' element has children' );
        return $s;
      }
      $extraIndent = 2;
    }
    else
    { $s = '';
      $extraIndent = 0;
    }

    // Add code from children
    if ($this->tag == 'textarea')
    { foreach ($this->children as $c) $s .= is_string($c) ? $c : $c->toHtml( 0 );
      $lineLength = 0; // To avoid white space before closing tag
      $multiLine = false;
    }
    elseif ($this->children)
    { $lineLength = $indent + strlen($s);
      $childIndent = $indent + ($s == '' ? 0 : $extraIndent);
//echo "this->children is ", DebugValue( $this->children ), "<br/>\n";
      foreach ($this->children as $c)
      { $childHtml = is_string($c) ? $c : $c->toHtml( $childIndent );
        $childLen = strlen($childHtml);
        $lineLength += $childLen;
//echo "In toHtml( $indent ) with tag {$this->tag}: child length is $childLen",
//     " bringing line length up to $lineLength (maxWidth is $maxWidth)<br/>\n";
        if ($lineLength > $maxWidth)
        { $multiLine = true;
          $s .= "\n" . str_repeat( ' ', $childIndent ) . $childHtml;
          $lineLength = $indent + $extraIndent + $childLen;
//echo "After line overflow, line length is now $lineLength<br/>\n";
        }
        else $s .= $childHtml;
    } }

    // Add closing tag
    if ($this->tag)
    { if ($multiLine || $lineLength + strlen( $this->tag ) + 3 > $maxWidth)
        $s .= "\n" . str_repeat( ' ', $indent );
      $s .= "</{$this->tag}>";
    }

//echo "Returning value from toHtml( $indent ) with tag {$this->tag}<br/>\n", $s, "\nEnd of return value from toHtml($indent)<br/>\n";
    return $s;
  }

  // =====================================================================================
  // H t m l -> W r a p
  // ==================
  // Create a new HTML element with the given attributes and use the current HTML element
  // as it's contents; return the new element.
  public function wrap( $tag )
  {
    $parent = new Html( $tag );
    for ($i = 1; $i < func_num_args(); $i += 2)
    { $attributeName = func_get_arg($i);
      $attributeValue = func_get_arg($i+1);
      $parent->addAttribute($attributeName, $attributeValue );
    }
    return $parent->add( $this );
  }
}
?>
