my $old = <<'OLD';
'completionpercenttype' . $suffix, 'completionpercentenabled' . $suffix, 'notchecked'
OLD
chop $old;
my $new = <<'NEW';
'completionpercenttype' . $suffix, 'completionpercentenabled', 'notchecked'
NEW
chop $new;
s/\Q$old\E/$new/ or die "F05 did not match";
