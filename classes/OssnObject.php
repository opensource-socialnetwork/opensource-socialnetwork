<?php
/**
 * Open Source Social Network
 *
 * @package   Open Source Social Network (OSSN)
 * @author    OSSN Core Team <info@openteknik.com>
 * @copyright (C) OpenTeknik LLC
 * @license   Open Source Social Network License (OSSN LICENSE)  http://www.opensource-socialnetwork.org/licence
 * @link      https://www.opensource-socialnetwork.org/
 */
class OssnObject extends OssnEntities {
		/**
		 * Initialize the objects.
		 *
		 * @return void
		 */
		public function __construct($guid = 0) {
				$this->data = new stdClass();
				//part for v5 added,  shouldn't used before v5 release in any component.
				if(!empty($guid)) {
						$object = ossn_get_object($guid);
						if($object) {
								foreach ($object as $item => $val) {
										$this->{$item} = $val;
								}
						} else {
								//OSSN DB exceptions must start with 1<exception code>
								throw new Exception("Failed to load object using {$guid}", 1404);
						}
				}
				//part end for v5 added,  shouldn't used before v5 release in any component.
		}
		/**
		 * Initialize the attributes
		 *
		 * @return void
		 */
		public function initAttributes() {
				$this->time_created = time();
				if(empty($this->subtype)) {
						$this->subtype = null;
				}
				if(empty($this->order_by)) {
						$this->order_by = '';
				}
				if(!isset($this->description)) {
						$this->description = '';
				}
				if(!isset($this->title)) {
						$this->title = '';
				}
		}

		/** requires $object->(owner_guid, type, subtype, title, description)
		 *
		 * @return boolean
		 */
		public function addObject() {
				self::initAttributes();
				if(empty($this->owner_guid) || empty($this->type)) {
						return false;
				}
				$params['into']  = 'ossn_object';
				$params['names'] = array(
						'owner_guid',
						'type',
						'subtype',
						'time_created',
						'time_updated',
						'title',
						'description',
				);
				$params['values'] = array(
						$this->owner_guid,
						$this->type,
						$this->subtype,
						$this->time_created,
						$this->time_created, //time_update = time_created
						$this->title,
						$this->description,
				);
				$create = ossn_call_hook(
						'object',
						'create',
						array(
								'params'   => $params,
								'instance' => $this,
						),
						true
				);
				if($create) {
						if($this->insert($params)) {
								$this->createdObject = $this->getLastEntry();
								if(isset($this->data) && is_object($this->data)) {
										foreach ($this->data as $name => $value) {
												$this->owner_guid = $this->createdObject;
												$this->type       = 'object';
												$this->subtype    = $name;
												$this->value      = $value;
												$this->add();
										}
								}
								$args['guid']         = $this->createdObject;
								$args['owner_guid']   = $params['values'][0];
								$args['type']         = $params['values'][1];
								$args['subtype']      = $params['values'][2];
								$args['time_created'] = $params['values'][3];
								$args['title']        = $params['values'][4];
								$args['description']  = $params['values'][5];
								ossn_trigger_callback('object', 'created', $args);
								return $this->createdObject;
						}
				}
				return false;
		}

		/**
		 * Get object by object guid;
		 * Requires $object->object_guid
		 *
		 * @return object|boolean
		 */
		public function getObjectById() {
				self::initAttributes();
				if(empty($this->object_guid)) {
						return false;
				}

				unset($this->order_by);

				$items = $this->fetchObjectsByGuids(array((int) $this->object_guid));
				$guid  = (int) $this->object_guid;

				if(isset($items[$guid])) {
						return $items[$guid];
				}
				return false;
		}
		/**
		 * Get newly created object
		 *
		 * @return void|integer
		 */
		public function getObjectId() {
				if(isset($this->createdObject)) {
						return $this->createdObject;
				}
		}

		/**
		 * Update Object;
		 *
		 * @param array $name Names
		 * @param array $value Values
		 * @param integer $guid Object guid
		 *
		 * @return boolean
		 */
		public function updateObject($name, $value, $guid) {
				self::initAttributes();
				if(empty($guid)) {
						return false;
				}
				$params['table']  = 'ossn_object';
				$params['names']  = $name;
				$params['values'] = $value;

				$count_names  = count($params['names']);
				$count_values = count($params['values']);

				if($count_names != $count_values) {
						return false;
				}
				$params['names'][]  = 'time_updated';
				$params['values'][] = time();

				$params['wheres'] = array(
						array(
								'name'     => 'guid',
								'operator' => '=',
								'value'    => $guid,
						),
				);

				if($this->update($params)) {
						if(isset($this->data)) {
								//[B] Unset properties on Group update #1994
								$owner_self   = false;
								$type_self    = false;
								$subtype_self = false;

								if(isset($this->owner_guid) && !empty($this->owner_guid)) {
										$owner_self = $this->owner_guid;
								}
								if(isset($this->type) && !empty($this->type)) {
										$type_self = $this->type;
								}
								if(isset($this->subtype) && !empty($this->subtype)) {
										$subtype_self = $this->subtype;
								}

								$this->owner_guid = $guid;
								$this->type       = 'object';
								unset($this->subtype);

								parent::save();

								if(!empty($owner_self)) {
										$this->owner_guid = $owner_self;
								}
								if(!empty($type_self)) {
										$this->type = $type_self;
								}
								if(!empty($subtype_self)) {
										$this->subtype = $subtype_self;
								}
						}
						//caching
						//invalidate
						$cache = new OssnDynamicCaching();
						if($cache->isAvailableEnabled()) {
								$cache->handler()->delete("OssnObject->getObjectById():guid={$guid}");
						}
						return true;
				}
				return false;
		}

		/**
		 * Delete object;
		 *
		 * @param integer $object Object guid
		 *
		 * @return boolean
		 */
		public function deleteObject($object = '') {
				self::initAttributes();
				if(isset($this->guid)) {
						$object = $this->guid;
				}
				if(empty($object)) {
						return false;
				}
				$vars         = array();
				$vars['guid'] = $object;
				ossn_trigger_callback('object', 'before:delete', $vars);
				//delete entites of (this) object
				if($this->deleteByOwnerGuid($object, 'object')) {
						$data = ossn_get_userdata("object/{$object}/");
						if(is_dir($data)) {
								OssnFile::DeleteDir($data);
						}
				}
				$delete['from']   = 'ossn_object';
				$delete['wheres'] = array(
						array(
								'name'     => 'guid',
								'operator' => '=',
								'value'    => $object,
						),
				);
				if($this->delete($delete)) {
						//caching
						//invalidate
						$cache = new OssnDynamicCaching();
						if($cache->isAvailableEnabled()) {
								$cache->handler()->delete("OssnObject->getObjectById():guid={$object}");
						}
						ossn_trigger_callback('object', 'deleted', $vars);
						return true;
				}
				return false;
		}
		/**
		 * Search object by its title, description etc
		 *
		 * @param string  $params['search_type']    true(default) to performs matching on a per-character basis false for performs matching on exact value.
		 * @param string  $params['subtype']        Valid object subtype
		 * @param string  $params['type']           Valid object type
		 * @param string  $params['title']          Valid object title
		 * @param string  $params['description']    Valid object description
		 * @param int     $params['owner_guid']     A valid owner guid, which results integer value
		 * @param array   $params['entities_pairs'] A entities pairs options, must be array
		 * @param boolean $params['count']          True if you wanted to count search items.
		 * @param int     $params['limit']          Result limit default, Default is 10 values
		 * @param string  $params['order_by']       To show result in specific order. Default is Ascending
		 *
		 * @return array|boolean
		 */
		public function searchObject(array $params = array()) {
				self::initAttributes();
				if(empty($params)) {
						return false;
				}
				//prepare default attributes
				$default = array(
						'params'         => false,
						'search_type'    => true,
						'distinct'       => false,
						'subtype'        => false,
						'type'           => false,
						'owner_guid'     => false,
						'limit'          => false,
						'order_by'       => false,
						'offset'         => input('offset', '', 1),
						'page_limit'     => ossn_call_hook('pagination', 'page_limit', false, 10), //call hook for page limit
						'count'          => false,
						'entities_pairs' => false,
				);

				$options = array_merge($default, $params);
				$wheres  = array();
				$params  = array();
				//validate offset values
				if($options['limit'] !== false && $options['limit'] != 0 && $options['page_limit'] != 0) {
						$offset_vals = ceil($options['limit'] / $options['page_limit']);
						$offset_vals = abs($offset_vals);
						$offset_vals = range(1, $offset_vals);
						if(!in_array($options['offset'], $offset_vals)) {
								return false;
						}
				}
				//get only required result, don't bust your server memory
				$getlimit = $this->generateLimit($options['limit'], $options['page_limit'], $options['offset']);
				if($getlimit) {
						$options['limit'] = $getlimit;
				}

				if(!empty($options['object_guid'])) {
						if(!is_array($options['object_guid'])) {
								$wheres[] = array(
										'name'       => 'o.guid',
										'comparator' => '=',
										'value'      => $options['object_guid'],
								);
						} elseif(is_array($options['object_guid']) && !empty($options['object_guid'])) {
								$wheres[] = array(
										'name'       => 'o.guid',
										'comparator' => 'IN',
										'value'      => $options['object_guid'],
								);
						}
				}
				if(!empty($options['subtype'])) {
						if(!is_array($options['subtype'])) {
								$wheres[] = array(
										'name'       => 'o.subtype',
										'comparator' => '=',
										'value'      => $options['subtype'],
								);
						} elseif(is_array($options['subtype']) && !empty($options['subtype'])) {
								$wheres[] = array(
										'name'       => 'o.subtype',
										'comparator' => 'IN',
										'value'      => $options['subtype'],
								);
						}
				}
				if(!empty($options['type'])) {
						if(!is_array($options['type'])) {
								$wheres[] = array(
										'name'       => 'o.type',
										'comparator' => '=',
										'value'      => $options['type'],
								);
						} elseif(is_array($options['type']) && !empty($options['type'])) {
								$wheres[] = array(
										'name'       => 'o.type',
										'comparator' => 'IN',
										'value'      => $options['type'],
								);
						}
				}
				if(!empty($options['owner_guid'])) {
						if(!is_array($options['owner_guid'])) {
								$wheres[] = array(
										'name'       => 'o.owner_guid',
										'comparator' => '=',
										'value'      => $options['owner_guid'],
								);
						} elseif(is_array($options['owner_guid']) && !empty($options['owner_guid'])) {
								$wheres[] = array(
										'name'       => 'o.owner_guid',
										'comparator' => 'IN',
										'value'      => $options['owner_guid'],
								);
						}
				}
				//check if developer want to search title or description
				if($options['search_type'] === true) {
						if(!empty($options['title'])) {
								$wheres[] = OssnDatabase::wheres('o.title', 'LIKE', "%{$options['title']}%");
						}
						if(!empty($options['description'])) {
								$wheres[] = OssnDatabase::wheres('o.description', 'LIKE', "%{$options['description']}%");
						}
				} elseif($options['search_type'] === false) {
						if(!empty($options['title'])) {
								$wheres[] = OssnDatabase::wheres('o.title', '=', $options['title']);
						}
						if(!empty($options['description'])) {
								$wheres[] = OssnDatabase::wheres('o.description', '=', $options['description']);
						}
				}
				if(isset($options['entities_pairs']) && is_array($options['entities_pairs'])) {
						foreach ($options['entities_pairs'] as $key => $pair) {
								$comparator = empty($pair['comparator']) ? '=' : $pair['comparator'];
								if(!empty($pair['name']) && isset($pair['value']) && !empty($comparator)) {
										$wheres[] = "e{$key}.type='object'";
										$wheres[] = "e{$key}.subtype='{$pair['name']}'";

										if(isset($pair['wheres']) && !empty($pair['wheres'])) {
												$wheres[] = str_replace('[this].', "emd{$key}.", $pair['wheres']);
										} else {
												$wheres[] = OssnDatabase::wheres("emd{$key}.value", $comparator, $pair['value']);
										}

										$params['joins'][] = "JOIN ossn_entities as e{$key} ON e{$key}.owner_guid=o.guid";
										$params['joins'][] = "JOIN ossn_entities_metadata as emd{$key} ON e{$key}.guid=emd{$key}.guid";
								}
						}
				}
				if(isset($options['wheres']) && !empty($options['wheres'])) {
						if(!is_array($options['wheres'])) {
								$wheres[] = $options['wheres'];
						} else {
								foreach ($options['wheres'] as $witem) {
										$wheres[] = $witem;
								}
						}
				}
				if(isset($options['joins']) && !empty($options['joins']) && is_array($options['joins'])) {
						foreach ($options['joins'] as $jitem) {
								$params['joins'][] = $jitem;
						}
				}
				$distinct = '';
				if($options['distinct'] === true) {
						$distinct = 'DISTINCT ';
				}
				//prepare search
				$params['from']   = 'ossn_object as o';
				$params['params'] = array(
						"{$distinct} o.guid, o.time_created",
				);
				$params['wheres']   = $wheres;
				$params['order_by'] = $options['order_by'];
				$params['limit']    = $options['limit'];

				if(!$options['order_by']) {
						$params['order_by'] = 'o.guid ASC';
				}
				if(isset($options['group_by']) && !empty($options['group_by'])) {
						$params['group_by'] = $options['group_by'];
				}
				//override params
				if(isset($options['params']) && !empty($options['params'])) {
						$params['params'] = $options['params'];
				}
				//prepare count data;
				if($options['count'] === true) {
						unset($params['params']);
						unset($params['limit']);
						unset($params['order_by']);

						$count           = array();
						$count['params'] = array(
								"count({$distinct}o.guid) as total",
						);
						$count = array_merge($params, $count);
						return $this->select($count)->total;
				}
				//load fetch query after count condition #1316
				$this->get = $this->select($params, true);
				if($this->get) {
						$guids = array();
						foreach($this->get as $row) {
								if(isset($row->guid) && (int) $row->guid > 0) {
										$guids[] = (int) $row->guid;
								}
						}

						$byGuid = $this->fetchObjectsByGuids($guids);
						if(!empty($byGuid)) {
								return array_values($byGuid);
						}
				}
				return false;
		}
		/**
		 * Load hydrated OssnObject instances for one or more GUIDs.
		 *
		 * Checks OssnDynamicCaching first, fetches missing base rows and entity
		 * metadata in batches, hydrates via hydrate(), and preserves input order.
		 *
		 * @param array $guids Object GUIDs
		 *
		 * @return array Map of [guid => OssnObject]
		 */
		protected function fetchObjectsByGuids(array $guids) {
				$cleanGuids = array();
				foreach($guids as $guid) {
						$id = (int) $guid;
						if($id > 0) {
								$cleanGuids[$id] = $id;
						}
				}

				if(empty($cleanGuids)) {
						return array();
				}

				$orderedGuids = array_values($cleanGuids);
				$cache        = new OssnDynamicCaching();
				$cacheActive  = $cache->isAvailableEnabled();
				$resolved     = array();
				$missingIds   = array();

				foreach($orderedGuids as $guid) {
						if($cacheActive) {
								try {
										$cached = $cache->handler()->get("OssnObject->getObjectById():guid={$guid}");
										if($cached instanceof OssnObject) {
												$resolved[$guid] = $cached;
												continue;
										}
										$resolved[$guid] = $this->hydrate((array) $cached, array());
										continue;
								} catch (OssnDynamicCacheKeyNotExists $e) {
										// Cache miss; queue GUID for batch fetch.
								}
						}
						$missingIds[] = $guid;
				}
				if(!empty($missingIds)) {
						$rowsByGuid = array();
						$chunks     = array_chunk($missingIds, 100);
						foreach($chunks as $chunk) {
								$arg = array(
										'from'   => 'ossn_object AS o',
										'params' => array(
												'o.guid',
												'o.time_created',
												'o.time_updated',
												'o.owner_guid',
												'o.description',
												'o.title',
												'o.type',
												'o.subtype',
										),
										'wheres' => array(
												OssnDatabase::wheres('o.guid', 'IN', $chunk),				  
										),
								);
								$rows   = $this->select($arg, true);
								if($rows) {
										foreach($rows as $row) {
												$rowsByGuid[(int) $row->guid] = $row;
										}
								}
						}
						$metaMap = $this->fetchMetadataBatched('object', $missingIds);
						foreach($missingIds as $guid) {
								if(isset($rowsByGuid[$guid])) {
										$rowMeta         = isset($metaMap[$guid]) ? $metaMap[$guid] : array();
										$item            = $this->hydrate($rowsByGuid[$guid], $rowMeta);
										$resolved[$guid] = $item;

										if($cacheActive) {
												$cache->handler()->store("OssnObject->getObjectById():guid={$guid}", $item);
										}
								}
						}
				}

				$objects = array();
				foreach($orderedGuids as $guid) {
						if(isset($resolved[$guid])) {
								$objects[$guid] = $resolved[$guid];
						}
				}

				return $objects;
		}		
		/**
		 * A object save function
		 *
		 * Note updateObject does same job but its requires extra parements
		 * updateObject may be removed in v5
		 *
		 * @return boolean
		 */
		public function save() {
				if(!isset($this->guid)) {
						return $this->addObject();
				}
				if(isset($this->guid) && !empty($this->guid)) {
						$names = array(
								'title',
								'description',
								'type',
								'subtype',
								'owner_guid',
						);
						$values = array(
								$this->title,
								$this->description,
								$this->type,
								$this->subtype,
								$this->owner_guid,
						);
						if($this->updateObject($names, $values, $this->guid)) {
								ossn_trigger_callback('object', 'save', array(
										'object' => $this,
								));
								return true;
						}
				}
				return false;
		}
}