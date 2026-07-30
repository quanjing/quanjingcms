<?php

namespace app\admin\validate;

use app\admin\model\SysVersion;
use think\Validate;

class SysVersionValidate extends Validate
{
    protected $rule = [
        'id' => 'require|integer',
        'version_name' => 'require|max:100',
        'version_no' => 'require|max:50|regex:/^[A-Za-z0-9._-]+$/|checkUniqueVersion',
        'version_code' => 'integer|egt:0',
        'platform' => 'require|in:web,android,ios,desktop,miniprogram',
        'release_type' => 'in:1,2,3',
        'status' => 'in:0,1',
        'force_update' => 'in:0,1',
        'download_url' => 'max:500',
        'release_time' => 'checkReleaseTime',
        'content' => 'max:5000',
        'remark' => 'max:500',
    ];

    protected $message = [
        'id.require' => '参数错误',
        'id.integer' => '参数错误',
        'version_name.require' => '版本名称不能为空',
        'version_name.max' => '版本名称长度不能超过100个字符',
        'version_no.require' => '版本号不能为空',
        'version_no.max' => '版本号长度不能超过50个字符',
        'version_no.regex' => '版本号只能包含字母、数字、点、中横线或下划线',
        'version_code.integer' => '内部版本号必须为整数',
        'version_code.egt' => '内部版本号不能小于0',
        'platform.require' => '发布平台不能为空',
        'platform.in' => '发布平台参数错误',
        'release_type.in' => '发布类型参数错误',
        'status.in' => '状态参数错误',
        'force_update.in' => '强制更新参数错误',
        'download_url.max' => '下载地址长度不能超过500个字符',
        'content.max' => '更新说明长度不能超过5000个字符',
        'remark.max' => '备注长度不能超过500个字符',
    ];

    protected $scene = [
        'create' => [
            'version_name',
            'version_no',
            'version_code',
            'platform',
            'release_type',
            'status',
            'force_update',
            'download_url',
            'release_time',
            'content',
            'remark',
        ],
        'update' => [
            'id',
            'version_name',
            'version_no',
            'version_code',
            'platform',
            'release_type',
            'status',
            'force_update',
            'download_url',
            'release_time',
            'content',
            'remark',
        ],
        'detail' => ['id'],
        'delete' => ['id'],
    ];

    protected function checkUniqueVersion($value, $rule, array $data): bool|string
    {
        $versionNo = trim((string) $value);
        $platform = trim((string) ($data['platform'] ?? ''));

        if ($versionNo === '' || $platform === '') {
            return true;
        }

        $query = SysVersion::notDeleted()
            ->where('platform', $platform)
            ->where('version_no', $versionNo);

        if (!empty($data['id'])) {
            $query->where('id', '<>', (int) $data['id']);
        }

        return $query->count() > 0 ? '该平台下版本号已存在' : true;
    }

    protected function checkReleaseTime($value): bool|string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        return strtotime($value) === false ? '发布时间格式错误' : true;
    }
}
