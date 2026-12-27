my $old = <<'OLD';
        $checklists->close();
    } finally {
        \mod_checklist\local\previous_completions::set_bulk_update(false);

OLD
chop $old;
my $new = <<'NEW';
        $checklists->close();
        \mod_checklist\local\previous_completions::set_bulk_update(false);
    } finally {

NEW
chop $new;
s/\Q$old\E/$new/ or die "R01 did not match";
