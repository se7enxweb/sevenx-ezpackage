<?php
/**
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * Template operator share_metadata( $node, hash( 'page_title', ... ) ): see xrowMetadataShare::forNode().
 */
class xrowMetadataShareOperator
{
    function operatorList()
    {
        return array( 'share_metadata' );
    }

    function namedParameterPerOperator()
    {
        return true;
    }

    function namedParameterList()
    {
        return array(
            'share_metadata' => array(
                'node' => array( 'type' => 'mixed', 'required' => false, 'default' => null ),
                'context' => array( 'type' => 'array', 'required' => false, 'default' => array() )
            )
        );
    }

    /**
     * @param mixed $node a node object, or a node id (int or digit string > 0)
     * @return eZContentObjectTreeNode|int|null the node, a valid id to fetch, or null
     */
    public static function normalizeNode( $node )
    {
        if ( $node instanceof eZContentObjectTreeNode )
            return $node;
        if ( ( is_int( $node ) && $node > 0 ) || ( is_string( $node ) && preg_match( '/^[1-9][0-9]*$/', $node ) === 1 ) )
            return (int)$node;
        return null;
    }

    function modify( $tpl, $operatorName, $operatorParameters, &$rootNamespace, &$currentNamespace, &$operatorValue, &$namedParameters )
    {
        if ( $operatorName === 'share_metadata' )
        {
            $node = self::normalizeNode( $namedParameters['node'] );
            if ( is_int( $node ) )
                $node = eZContentObjectTreeNode::fetch( $node );
            $node = $node instanceof eZContentObjectTreeNode ? xrowMetadataShare::readableNode( $node ) : null;
            $operatorValue = xrowMetadataShare::forNode(
                $node,
                (array)$namedParameters['context']
            );
        }
    }
}
