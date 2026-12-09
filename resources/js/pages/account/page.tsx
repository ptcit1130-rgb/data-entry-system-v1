import {
    useTable,
    type ColumnFiltersState,
    type ColumnVisibilityState,
    type SortingState,
} from "@tanstack/react-table";
import { Head, Form } from "@inertiajs/react";
import { PlusCircleIcon, SaveIcon } from "lucide-react";
import { useState } from "react";
import { Breadcrumbs } from "@/components/breadcrumbs";
import { dashboard } from "@/routes";
import { index as usersIndex, store, update, destroy } from "@/routes/users";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Field, FieldGroup } from "@/components/ui/field";
import InputError from "@/components/input-error";
import { features } from "@/components/data-table/features";
import { DataTable } from "@/components/data-table/data-table";
import { DataTableViewOptions } from "@/components/data-table/view-option";
import { columns } from "@/pages/account/column";
import { User } from "@/types/user";
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from "@/components/ui/alert-dialog";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";

type Props = {
    users: User[];
    roles: string[];
    tenant_branches: { id: number; name: string; complete_address: string }[];
};

export default function Page({ users, roles, tenant_branches }: Props) {
    const [sorting, setSorting] = useState<SortingState>([]);
    const [columnFilters, setColumnFilters] = useState<ColumnFiltersState>([]);
    const [columnVisibility, setColumnVisibility] =
        useState<ColumnVisibilityState>({});
    const [rowSelection, setRowSelection] = useState({});

    const [open, setOpen] = useState(false);
    const [isEditing, setIsEditing] = useState(false);
    const [selectedUser, setSelected] = useState<User | null>(null);
    const [role, setRole] = useState<string>("");

    const [deleteOpen, setDeleteOpen] = useState(false);
    const [userToDelete, setToDelete] = useState<User | null>(null);

    const [branchId, setBranchId] = useState<string>("");
    const isSuper = role === "super admin";

    const selectedBranch = tenant_branches.find(
        (b) => b.id.toString() === branchId,
    );

    const tableColumns = columns({
        onEdit: (user) => {
            setSelected(user);
            setRole(user.role ?? "");
            setBranchId(user.tenant_branch_id?.toString() ?? "");
            setIsEditing(true);
            setOpen(true);
        },
        onDelete: (user) => {
            setToDelete(user);
            setDeleteOpen(true);
        },
    });

    const table = useTable({
        features,
        data: users,
        columns: tableColumns,
        onSortingChange: setSorting,
        onColumnFiltersChange: setColumnFilters,
        onColumnVisibilityChange: setColumnVisibility,
        onRowSelectionChange: setRowSelection,
        state: { sorting, columnFilters, columnVisibility, rowSelection },
    });

    const formAction =
        isEditing && selectedUser ? update.form(selectedUser.id) : store.form();
    const deleteAction = userToDelete ? destroy.form(userToDelete.id) : null;

    return (
        <>
            <Head title="User Accounts" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <Breadcrumbs
                    breadcrumbs={[
                        { title: "Dashboard", href: dashboard() },
                        { title: "User Accounts", href: usersIndex() },
                    ]}
                />

                <div>
                    <div className="space-y-1">
                        <h1 className="text-2xl font-semibold tracking-tight">
                            User Accounts
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Manage users, their roles and tenant branch.
                        </p>
                    </div>

                    <div className="flex justify-end">
                        <Button
                            onClick={() => {
                                setSelected(null);
                                setRole("");
                                setBranchId("");
                                setIsEditing(false);
                                setOpen(true);
                            }}
                        >
                            <PlusCircleIcon /> New
                        </Button>
                    </div>

                    <div className="flex items-center justify-between gap-5 py-4">
                        <Input
                            placeholder="Filter by name..."
                            className="max-w-sm"
                            value={
                                (table
                                    .getColumn("name")
                                    ?.getFilterValue() as string) ?? ""
                            }
                            onChange={(e) =>
                                table
                                    .getColumn("name")
                                    ?.setFilterValue(e.target.value)
                            }
                        />
                        <DataTableViewOptions table={table} />
                    </div>

                    <DataTable table={table} />
                </div>
            </div>

            {/* Create / Edit */}
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>
                            {isEditing ? "Edit user." : "New user."}
                        </DialogTitle>
                        <DialogDescription>
                            {isEditing
                                ? "Update user information."
                                : "Create a new user account."}
                        </DialogDescription>
                    </DialogHeader>

                    <Form
                        {...formAction}
                        resetOnSuccess={["password", "password_confirmation"]}
                        onSuccess={() => setOpen(false)}
                    >
                        {({ processing, errors }) => (
                            <div className="space-y-4">
                                <FieldGroup className="gap-4">
                                    <Field>
                                        <Label htmlFor="name" required>
                                            Name
                                        </Label>
                                        <Input
                                            id="name"
                                            name="name"
                                            defaultValue={selectedUser?.name}
                                        />
                                        <InputError message={errors.name} />
                                    </Field>

                                    <Field>
                                        <Label htmlFor="email" required>
                                            Email
                                        </Label>
                                        <Input
                                            id="email"
                                            name="email"
                                            type="email"
                                            defaultValue={selectedUser?.email}
                                        />
                                        <InputError message={errors.email} />
                                    </Field>

                                    <Field>
                                        <Label htmlFor="role" required>
                                            Role
                                        </Label>
                                        <Select
                                            name="role"
                                            value={role}
                                            onValueChange={(v) => {
                                                setRole(v);
                                                if (v === "super admin")
                                                    setBranchId("");
                                            }}
                                        >
                                            <SelectTrigger
                                                id="role"
                                                className="w-full"
                                            >
                                                <SelectValue placeholder="Select role" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {roles.map((r) => (
                                                    <SelectItem
                                                        key={r}
                                                        value={r}
                                                        className="capitalize"
                                                    >
                                                        {r}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <InputError message={errors.role} />
                                    </Field>

                                    <Field>
                                        <Label
                                            htmlFor="tenant_branch_id"
                                            required={!isSuper}
                                        >
                                            Address
                                        </Label>
                                        <Select
                                            name="tenant_branch_id"
                                            value={branchId}
                                            onValueChange={setBranchId}
                                            disabled={isSuper}
                                        >
                                            <SelectTrigger
                                                id="tenant_branch_id"
                                                className="w-full"
                                            >
                                                <SelectValue
                                                    placeholder={
                                                        isSuper
                                                            ? "Not applicable (super admin)"
                                                            : "Select address"
                                                    }
                                                >
                                                    {selectedBranch
                                                        ? selectedBranch.complete_address ||
                                                          selectedBranch.name
                                                        : null}
                                                </SelectValue>
                                            </SelectTrigger>
                                            <SelectContent>
                                                {tenant_branches.map((b) => (
                                                    <SelectItem
                                                        key={b.id}
                                                        value={b.id.toString()}
                                                    >
                                                        <div className="flex flex-col items-start">
                                                            <span>
                                                                {b.complete_address ||
                                                                    "No address"}
                                                            </span>
                                                            <span className="text-xs text-muted-foreground">
                                                                {b.name}
                                                            </span>
                                                        </div>
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <InputError
                                            message={errors.tenant_branch_id}
                                        />
                                    </Field>

                                    <Field>
                                        <Label
                                            htmlFor="password"
                                            required={!isEditing}
                                        >
                                            Password
                                        </Label>
                                        <Input
                                            id="password"
                                            name="password"
                                            type="password"
                                            autoComplete="new-password"
                                            placeholder={
                                                isEditing
                                                    ? "Leave blank to keep current"
                                                    : ""
                                            }
                                        />
                                        <InputError message={errors.password} />
                                    </Field>

                                    <Field>
                                        <Label
                                            htmlFor="password_confirmation"
                                            required={!isEditing}
                                        >
                                            Confirm password
                                        </Label>
                                        <Input
                                            id="password_confirmation"
                                            name="password_confirmation"
                                            type="password"
                                            autoComplete="new-password"
                                        />
                                    </Field>
                                </FieldGroup>

                                <DialogFooter>
                                    <DialogClose asChild>
                                        <Button type="button" variant="outline">
                                            Cancel
                                        </Button>
                                    </DialogClose>
                                    <Button type="submit" disabled={processing}>
                                        <SaveIcon /> Save
                                    </Button>
                                </DialogFooter>
                            </div>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>

            {/* Delete */}
            <AlertDialog
                open={deleteOpen}
                onOpenChange={(v) => {
                    setDeleteOpen(v);
                    if (!v) setToDelete(null);
                }}
            >
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>
                            Are you absolutely sure?
                        </AlertDialogTitle>
                        <AlertDialogDescription>
                            This will permanently delete{" "}
                            <strong>{userToDelete?.name}</strong>. This action
                            cannot be undone.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Cancel</AlertDialogCancel>
                        {deleteAction && (
                            <Form
                                {...deleteAction}
                                onSuccess={() => {
                                    setDeleteOpen(false);
                                    setToDelete(null);
                                }}
                            >
                                {({ processing }) => (
                                    <Button
                                        type="submit"
                                        variant="destructive"
                                        disabled={processing}
                                    >
                                        Delete
                                    </Button>
                                )}
                            </Form>
                        )}
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </>
    );
}

Page.layout = {
    breadcrumbs: [{ title: "User Accounts", href: usersIndex() }],
};
