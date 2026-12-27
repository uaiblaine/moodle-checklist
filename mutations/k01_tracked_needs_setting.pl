my $old = <<'OLD';
!$courseid || !get_config('mod_checklist', 'linkcourses')
OLD
chop $old;
my $new = <<'NEW';
!$courseid
NEW
chop $new;
s/\Q$old\E/$new/ or die "K01 did not match";
