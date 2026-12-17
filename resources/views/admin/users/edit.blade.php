<x-app-layout :title="'編輯用戶：' . $user->name">
    <x-ui.page title="編輯用戶" :subtitle="$user->name" :back="route('admin.users.index')" back-label="用戶管理" width="narrow">
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-6">
            @csrf
            @method('PATCH')

            <section>
                <h2 class="ui-section">基本資料</h2>
                <div class="ui-card-pad space-y-4">
                    <div>
                        <label for="name" class="ui-label">姓名 <span class="text-stop">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required
                               @class(['ui-input', 'outline-2 outline-stop' => $errors->has('name')])>
                        @error('name') <p class="ui-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="ui-label">Email <span class="text-stop">*</span></label>
                        <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required
                               @class(['ui-input', 'outline-2 outline-stop' => $errors->has('email')])>
                        @error('email') <p class="ui-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section>
                <h2 class="ui-section">重設密碼</h2>
                <div class="ui-card-pad space-y-4">
                    <div>
                        <label for="password" class="ui-label">新密碼</label>
                        <input type="password" id="password" name="password" autocomplete="new-password" placeholder="留空表示不修改"
                               @class(['ui-input', 'outline-2 outline-stop' => $errors->has('password')])>
                        @error('password') <p class="ui-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="ui-label">確認新密碼</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" class="ui-input">
                    </div>
                </div>
                <p class="ui-footnote">至少 8 個字元，需包含大寫字母、小寫字母、數字、特殊符號四類中的至少三類。</p>
            </section>

            <div class="flex justify-end gap-2">
                <a href="{{ route('admin.users.index') }}" class="ui-btn ui-btn-gray">取消</a>
                <button type="submit" class="ui-btn ui-btn-primary">儲存變更</button>
            </div>
        </form>
    </x-ui.page>
</x-app-layout>
