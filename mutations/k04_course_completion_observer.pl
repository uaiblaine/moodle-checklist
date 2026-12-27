my $old = <<'OLD';
    if (!checklist_item::is_tracked_course($courseid)) {
        return;
    }

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "K04 did not match";
